<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\MidtransService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class MidtransController extends Controller
{
    /**
     * Send the buyer to the Midtrans payment page.
     */
    public function pay(Request $request, Order $order, MidtransService $midtransService): RedirectResponse
    {
        abort_unless(MidtransService::isEnabled(), 404);
        abort_unless($request->user()->id === $order->user_id, 403);

        try {
            return redirect()->away($midtransService->paymentUrl($order));
        } catch (ConnectionException|RequestException $exception) {
            report($exception);

            return redirect()
                ->route('orders.show', $order->booking_code)
                ->with('error', 'Halaman pembayaran Midtrans sedang tidak bisa dibuka. Coba lagi sebentar lagi atau gunakan transfer manual.');
        }
    }

    /**
     * Check the payment status when the buyer returns from Midtrans or asks for a re-check.
     */
    public function finish(Request $request, MidtransService $midtransService): RedirectResponse
    {
        abort_unless(MidtransService::isEnabled(), 404);

        $order = Order::where('booking_code', $request->string('order_id')->toString())->first();

        if (! $order) {
            return redirect()->route('orders.index');
        }

        Gate::authorize('view', $order);

        $redirect = redirect()->route('orders.show', $order->booking_code);

        try {
            $order = $midtransService->syncOrder($order);
        } catch (ConnectionException|RequestException $exception) {
            report($exception);

            return $redirect->with('error', 'Status pembayaran belum bisa dicek. Coba lagi sebentar lagi.');
        }

        return $order->status === OrderStatus::Paid
            ? $redirect->with('success', 'Pembayaran berhasil! E-Tiket Anda telah terbit.')
            : $redirect->with('status', 'Pembayaran belum kami terima. Kalau sudah membayar, tunggu sebentar lalu cek lagi statusnya.');
    }

    /**
     * Receive payment notifications from the Midtrans server.
     */
    public function notification(Request $request, MidtransService $midtransService): JsonResponse
    {
        abort_unless(MidtransService::isEnabled(), 404);

        if (! $midtransService->hasValidSignature($request->all())) {
            Log::warning('Midtrans: notifikasi ditolak karena signature tidak cocok. Cek MIDTRANS_SIGNATURE_KEY.', [
                'order_id' => $request->string('order_id')->limit(50)->toString(),
            ]);

            abort(403);
        }

        $order = Order::where('booking_code', $request->input('order_id'))->first();

        // Notifikasi percobaan dari dashboard Midtrans memakai order_id yang tidak ada di sini.
        if (! $order) {
            return response()->json(['message' => 'Pesanan tidak ditemukan, diabaikan.']);
        }

        try {
            $midtransService->handleNotification($order, $request->all());
        } catch (ConnectionException|RequestException $exception) {
            report($exception);

            // 503 membuat Midtrans mengirim ulang notifikasi.
            return response()->json(['message' => 'Status belum bisa dicek.'], 503);
        }

        return response()->json(['message' => 'OK']);
    }
}
