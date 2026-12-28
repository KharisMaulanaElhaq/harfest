<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(
        protected TicketService $ticketService
    ) {}

    /**
     * Upload payment proof for an order.
     */
    public function uploadProof(Order $order, UploadedFile $file, ?string $bankName = null, ?string $senderName = null): Payment
    {
        return DB::transaction(function () use ($order, $file, $bankName, $senderName) {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            // Hanya boleh upload jika status pending_payment atau rejected, dan belum expired
            if (! in_array($lockedOrder->status, [OrderStatus::PendingPayment, OrderStatus::Rejected], true)) {
                throw ValidationException::withMessages([
                    'proof' => 'Pesanan ini tidak dalam status yang memungkinkan unggah bukti pembayaran.',
                ]);
            }

            if ($lockedOrder->isExpired()) {
                throw ValidationException::withMessages([
                    'proof' => 'Batas waktu pembayaran untuk pesanan ini telah berakhir.',
                ]);
            }

            // Simpan file bukti transfer ke disk privat
            $proofPath = $file->store('payments', 'local');

            // Buat record pembayaran baru
            $payment = Payment::create([
                'order_id' => $lockedOrder->id,
                'proof_path' => $proofPath,
                'bank_name' => $bankName,
                'sender_name' => $senderName,
                'status' => PaymentStatus::Pending,
                'reject_reason' => null,
                'verified_by' => null,
                'verified_at' => null,
            ]);

            // Update status pesanan ke waiting_verification
            $lockedOrder->update([
                'status' => OrderStatus::WaitingVerification,
            ]);

            return $payment;
        });
    }

    /**
     * Record a payment settled by Midtrans and issue e-tickets.
     *
     * Idempotent: a transaction that is already recorded is ignored. When the order was already
     * paid, cancelled, or expired, the payment waits for an admin decision instead.
     */
    public function recordMidtransPayment(Order $order, string $transactionId, string $channel): Order
    {
        return DB::transaction(function () use ($order, $transactionId, $channel) {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (Payment::where('midtrans_transaction_id', $transactionId)->exists()) {
                return $lockedOrder;
            }

            $canIssueTickets = in_array($lockedOrder->status, [
                OrderStatus::PendingPayment,
                OrderStatus::WaitingVerification,
                OrderStatus::Rejected,
            ], true);

            if ($canIssueTickets) {
                // Bukti transfer manual yang masih antre tidak perlu diverifikasi lagi
                $lockedOrder->payments()->where('status', PaymentStatus::Pending)->update([
                    'status' => PaymentStatus::Rejected,
                    'reject_reason' => 'Pesanan sudah dibayar lewat Midtrans.',
                ]);
            }

            Payment::create([
                'order_id' => $lockedOrder->id,
                'midtrans_transaction_id' => $transactionId,
                'bank_name' => $channel,
                'sender_name' => $lockedOrder->user->name,
                'status' => $canIssueTickets ? PaymentStatus::Approved : PaymentStatus::Pending,
                'verified_at' => $canIssueTickets ? now() : null,
            ]);

            if ($canIssueTickets) {
                $lockedOrder->update(['status' => OrderStatus::Paid]);
                $this->ticketService->issue($lockedOrder);
            }

            return $lockedOrder;
        });
    }

    /**
     * Approve payment proof and issue e-tickets.
     *
     * Guarded against double-approve: throws ValidationException if the
     * payment has already been processed (status is no longer Pending).
     */
    public function approve(Payment $payment, User $admin): Order
    {
        return DB::transaction(function () use ($payment, $admin) {
            $lockedPayment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $order = Order::whereKey($lockedPayment->order_id)->lockForUpdate()->firstOrFail();

            // Guard: tolak jika pembayaran sudah pernah diproses sebelumnya
            if ($lockedPayment->status !== PaymentStatus::Pending) {
                throw ValidationException::withMessages([
                    'payment' => "Pembayaran ini tidak dapat disetujui karena statusnya sudah '{$lockedPayment->status->label()}'. Mungkin sudah diproses oleh admin lain.",
                ]);
            }

            $lockedPayment->update([
                'status' => PaymentStatus::Approved,
                'verified_by' => $admin->id,
                'verified_at' => now(),
            ]);

            $order->update([
                'status' => OrderStatus::Paid,
            ]);

            // Terbitkan E-Tiket QR
            $this->ticketService->issue($order);

            return $order;
        });
    }

    /**
     * Reject payment proof with mandatory reason.
     */
    public function reject(Payment $payment, User $admin, string $reason): Order
    {
        return DB::transaction(function () use ($payment, $admin, $reason) {
            $lockedPayment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $order = Order::whereKey($lockedPayment->order_id)->lockForUpdate()->firstOrFail();

            $lockedPayment->update([
                'status' => PaymentStatus::Rejected,
                'reject_reason' => $reason,
                'verified_by' => $admin->id,
                'verified_at' => now(),
            ]);

            // Pesanan yang sudah lunas atau ditutup tetap pada statusnya (mis. pembayaran Midtrans dobel atau terlambat)
            if (! in_array($order->status, [OrderStatus::Paid, OrderStatus::Expired, OrderStatus::Cancelled], true)) {
                // Batas bayar awal sudah lewat saat admin memeriksa, jadi pembeli diberi waktu baru untuk mengunggah ulang
                $order->update([
                    'status' => OrderStatus::Rejected,
                    'expires_at' => now()->addHours(config('harfest.reupload_deadline_hours', 24)),
                    'midtrans_redirect_url' => null,
                ]);
            }

            return $order;
        });
    }
}
