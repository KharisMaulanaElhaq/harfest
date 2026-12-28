<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MidtransService
{
    public function __construct(
        protected PaymentService $paymentService
    ) {}

    /**
     * Midtrans payment is offered only when the server key is configured.
     */
    public static function isEnabled(): bool
    {
        return filled(config('services.midtrans.server_key'));
    }

    public static function isSandbox(): bool
    {
        return ! config('services.midtrans.is_production');
    }

    /**
     * Return the Midtrans payment page URL for an order, creating the Snap transaction once.
     *
     * @throws ConnectionException
     * @throws RequestException
     */
    public function paymentUrl(Order $order): string
    {
        if (! in_array($order->status, [OrderStatus::PendingPayment, OrderStatus::Rejected], true)) {
            throw ValidationException::withMessages([
                'midtrans' => 'Pesanan ini tidak dalam status yang memungkinkan pembayaran.',
            ]);
        }

        if ($order->isExpired()) {
            throw ValidationException::withMessages([
                'midtrans' => 'Batas waktu pembayaran untuk pesanan ini telah berakhir.',
            ]);
        }

        if ($order->midtrans_redirect_url) {
            return $order->midtrans_redirect_url;
        }

        $redirectUrl = $this->request()
            ->withHeaders($this->notificationHeaders())
            ->post($this->snapBaseUrl().'/snap/v1/transactions', $this->transactionPayload($order))
            ->throw()
            ->json('redirect_url');

        $order->update(['midtrans_redirect_url' => $redirectUrl]);

        return $redirectUrl;
    }

    /**
     * Fetch the transaction status from Midtrans and mark the order as paid when it is settled.
     *
     * The status comes from the Midtrans API, never from the browser. It needs a server key with Core API Read access.
     *
     * @throws ConnectionException
     * @throws RequestException
     */
    public function syncOrder(Order $order): Order
    {
        $status = $this->request()
            ->get($this->apiBaseUrl().'/v2/'.rawurlencode($order->booking_code).'/status')
            ->throwUnlessStatus(fn (int $code) => $code === 200 || $code === 404)
            ->json() ?? [];

        return $this->settleOrder($order, $status);
    }

    /**
     * Process a notification whose signature is already verified.
     *
     * Midtrans answers 401 or 403 when the server key may not read transaction statuses. The signed
     * notification is used then, so a missing permission does not leave a paid order without tickets.
     *
     * @param  array<string, mixed>  $payload
     *
     * @throws ConnectionException
     * @throws RequestException
     */
    public function handleNotification(Order $order, array $payload): Order
    {
        try {
            return $this->syncOrder($order);
        } catch (RequestException $exception) {
            if (! in_array($exception->response->status(), [401, 403], true)) {
                throw $exception;
            }

            Log::warning('Midtrans: server key tidak boleh membaca status transaksi. Beri izin Core API: Read.', ['booking_code' => $order->booking_code]);

            return $this->settleOrder($order, $payload);
        }
    }

    /**
     * Mark the order as paid when the status is a settled payment that matches it.
     *
     * @param  array<string, mixed>  $status
     */
    protected function settleOrder(Order $order, array $status): Order
    {
        if (! $this->isPaid($status)) {
            return $order->refresh();
        }

        if (($status['order_id'] ?? null) !== $order->booking_code
            || (int) round((float) ($status['gross_amount'] ?? 0)) !== $order->total_price) {
            Log::error('Midtrans: data transaksi tidak cocok dengan pesanan.', ['booking_code' => $order->booking_code]);

            return $order->refresh();
        }

        return $this->paymentService->recordMidtransPayment(
            order: $order,
            transactionId: $status['transaction_id'],
            channel: $this->channelLabel($status),
        );
    }

    /**
     * Verify that a notification was signed by Midtrans.
     *
     * Midtrans signs with the Signature Secret Key since 28 October 2026, and with the server key before that.
     *
     * @param  array<string, mixed>  $payload
     */
    public function hasValidSignature(array $payload): bool
    {
        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $field) {
            if (! is_string($payload[$field] ?? null)) {
                return false;
            }
        }

        $signatureKey = config('services.midtrans.signature_key') ?: config('services.midtrans.server_key');
        $expected = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$signatureKey);

        return hash_equals($expected, $payload['signature_key']);
    }

    /**
     * @param  array<string, mixed>  $status
     */
    protected function isPaid(array $status): bool
    {
        return (string) ($status['status_code'] ?? '') === '200'
            && in_array($status['transaction_status'] ?? null, ['settlement', 'capture'], true)
            && ($status['fraud_status'] ?? 'accept') === 'accept'
            && filled($status['transaction_id'] ?? null);
    }

    /**
     * @param  array<string, mixed>  $status
     */
    protected function channelLabel(array $status): string
    {
        $bank = $status['va_numbers'][0]['bank'] ?? $status['bank'] ?? null;
        $label = 'Midtrans '.Str::headline($status['payment_type'] ?? '').($bank ? ' '.Str::upper($bank) : '');

        return Str::limit(trim($label), 50, '');
    }

    /**
     * @return array<string, mixed>
     */
    protected function transactionPayload(Order $order): array
    {
        $minutesLeft = max(1, (int) floor(now()->diffInMinutes($order->expires_at)));

        return [
            'transaction_details' => [
                'order_id' => $order->booking_code,
                'gross_amount' => $order->total_price,
            ],
            'item_details' => [[
                'id' => 'TIKET-'.$order->ticket_type_id,
                'price' => intdiv($order->total_price, $order->quantity),
                'quantity' => $order->quantity,
                'name' => Str::limit($order->ticketType->name, 50, ''),
            ]],
            'customer_details' => array_filter([
                'first_name' => $order->user->name,
                'email' => $order->user->email,
                'phone' => $order->user->phone,
            ]),
            'expiry' => [
                'start_time' => now()->format('Y-m-d H:i:s O'),
                'duration' => $minutesLeft,
                'unit' => 'minutes',
            ],
            'page_expiry' => [
                'duration' => $minutesLeft,
                'unit' => 'minutes',
            ],
            'callbacks' => [
                'finish' => route('midtrans.finish'),
            ],
        ];
    }

    /**
     * Tell Midtrans where to send notifications. Midtrans cannot reach a local http address, so it is skipped there.
     *
     * @return array<string, string>
     */
    protected function notificationHeaders(): array
    {
        $notificationUrl = route('midtrans.notification');

        return str_starts_with($notificationUrl, 'https://')
            ? ['X-Override-Notification' => $notificationUrl]
            : [];
    }

    protected function request(): PendingRequest
    {
        return Http::withBasicAuth((string) config('services.midtrans.server_key'), '')
            ->acceptJson()
            ->asJson()
            ->connectTimeout(5)
            ->timeout(15);
    }

    protected function snapBaseUrl(): string
    {
        return self::isSandbox() ? 'https://app.sandbox.midtrans.com' : 'https://app.midtrans.com';
    }

    protected function apiBaseUrl(): string
    {
        return self::isSandbox() ? 'https://api.sandbox.midtrans.com' : 'https://api.midtrans.com';
    }
}
