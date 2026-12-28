<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Order;
use App\Models\Payment;
use App\Models\TicketType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MidtransPaymentTest extends TestCase
{
    use RefreshDatabase;

    private const SERVER_KEY = 'SB-Mid-server-test';

    private const PAYMENT_PAGE = 'https://app.sandbox.midtrans.com/snap/v4/redirection/abc';

    protected User $user;

    protected Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.midtrans.server_key' => self::SERVER_KEY, 'services.midtrans.is_production' => false]);
        Http::preventStrayRequests();

        $this->user = User::factory()->create(['role' => UserRole::User, 'phone' => '081234567890']);

        $event = Event::create([
            'name' => 'Harfest 2026',
            'description' => 'Konser',
            'venue' => 'Lapangan Utama',
            'event_date' => now()->addDays(30),
        ]);

        $ticketType = TicketType::create([
            'event_id' => $event->id,
            'name' => 'Umum 3 Orang',
            'description' => 'Paket',
            'price' => 100000,
            'quota' => 50,
            'people_per_ticket' => 3,
            'requires_student_id' => false,
            'is_active' => true,
        ]);

        $this->order = Order::create([
            'booking_code' => 'HF1-20261223-TEST',
            'user_id' => $this->user->id,
            'ticket_type_id' => $ticketType->id,
            'quantity' => 2,
            'total_price' => 200000,
            'status' => OrderStatus::PendingPayment,
            'expires_at' => now()->addHours(24),
        ]);
    }

    public function test_buyer_is_sent_to_midtrans_and_the_payment_page_is_reused(): void
    {
        Http::fake(['app.sandbox.midtrans.com/*' => Http::response(['token' => 'abc', 'redirect_url' => self::PAYMENT_PAGE], 201)]);

        $this->actingAs($this->user);
        $this->post(route('orders.midtrans', $this->order->booking_code))->assertRedirect(self::PAYMENT_PAGE);
        $this->post(route('orders.midtrans', $this->order->booking_code))->assertRedirect(self::PAYMENT_PAGE);

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Basic '.base64_encode(self::SERVER_KEY.':'))
            && $request['transaction_details'] === ['order_id' => 'HF1-20261223-TEST', 'gross_amount' => 200000]
            && $request['item_details'][0]['price'] * $request['item_details'][0]['quantity'] === 200000);
    }

    public function test_payment_page_is_refused_for_other_users_and_closed_orders(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::User]))
            ->post(route('orders.midtrans', $this->order->booking_code))
            ->assertForbidden();

        $this->order->update(['expires_at' => now()->subMinute()]);
        $this->actingAs($this->user)
            ->post(route('orders.midtrans', $this->order->booking_code))
            ->assertSessionHasErrors('midtrans');
    }

    public function test_midtrans_failure_returns_buyer_to_the_order_with_an_error(): void
    {
        Http::fake(['app.sandbox.midtrans.com/*' => Http::response(['error_messages' => ['Access denied']], 401)]);

        $this->actingAs($this->user)
            ->post(route('orders.midtrans', $this->order->booking_code))
            ->assertRedirect(route('orders.show', $this->order->booking_code))
            ->assertSessionHas('error');

        $this->assertNull($this->order->refresh()->midtrans_redirect_url);
    }

    public function test_settled_notification_marks_order_paid_and_issues_tickets_once(): void
    {
        $this->fakeStatus(['transaction_status' => 'settlement']);

        $this->postJson(route('midtrans.notification'), $this->notification())->assertOk();
        $this->postJson(route('midtrans.notification'), $this->notification())->assertOk();

        $this->assertSame(OrderStatus::Paid, $this->order->refresh()->status);
        $this->assertSame(6, $this->order->tickets()->count());

        $payment = $this->order->payments()->sole();
        $this->assertSame(PaymentStatus::Approved, $payment->status);
        $this->assertSame('Midtrans Qris', $payment->bank_name);

        $this->actingAs($this->user)
            ->get(route('orders.show', $this->order->booking_code))
            ->assertOk()
            ->assertDontSee(route('files.payment', $payment->id));
    }

    public function test_notification_with_invalid_signature_is_rejected(): void
    {
        $this->postJson(route('midtrans.notification'), ['signature_key' => 'palsu'] + $this->notification())->assertForbidden();

        Http::assertNothingSent();
        $this->assertSame(OrderStatus::PendingPayment, $this->order->refresh()->status);
    }

    public function test_configured_signature_key_replaces_the_server_key(): void
    {
        config(['services.midtrans.signature_key' => 'signature-secret']);
        $this->fakeStatus(['transaction_status' => 'settlement']);

        $this->postJson(route('midtrans.notification'), $this->notification())->assertForbidden();
        $this->postJson(route('midtrans.notification'), [
            'signature_key' => hash('sha512', $this->order->booking_code.'200'.'200000.00'.'signature-secret'),
        ] + $this->notification())->assertOk();

        $this->assertSame(OrderStatus::Paid, $this->order->refresh()->status);
    }

    public function test_notification_for_unknown_order_is_acknowledged(): void
    {
        $this->postJson(route('midtrans.notification'), $this->notification('payment_notif_test_1'))->assertOk();
    }

    public function test_notification_asks_for_a_retry_when_status_cannot_be_checked(): void
    {
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response([], 500)]);

        $this->postJson(route('midtrans.notification'), $this->notification())->assertStatus(503);
    }

    public function test_signed_notification_is_used_when_server_key_may_not_read_status(): void
    {
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response(['status_code' => '403'], 403)]);

        $pending = ['transaction_status' => 'pending', 'transaction_id' => 'trx-1', 'payment_type' => 'bank_transfer', 'status_code' => '201'];
        $pending['signature_key'] = hash('sha512', $this->order->booking_code.'201'.'200000.00'.self::SERVER_KEY);
        $this->postJson(route('midtrans.notification'), $pending + $this->notification())->assertOk();
        $this->assertSame(OrderStatus::PendingPayment, $this->order->refresh()->status);

        $settled = ['transaction_id' => 'trx-1', 'payment_type' => 'bank_transfer'];
        $this->postJson(route('midtrans.notification'), $settled + $this->notification())->assertOk();
        $this->assertSame(OrderStatus::Paid, $this->order->refresh()->status);
        $this->assertSame(6, $this->order->tickets()->count());
    }

    public function test_order_stays_unpaid_when_transaction_is_not_a_matching_settlement(): void
    {
        $unpaid = [
            ['transaction_status' => 'pending', 'status_code' => '201'],
            ['transaction_status' => 'capture', 'fraud_status' => 'challenge'],
            ['transaction_status' => 'refund'],
            ['transaction_status' => 'settlement', 'gross_amount' => '1000.00'],
            ['transaction_status' => 'settlement', 'order_id' => 'HF1-20261223-LAIN'],
        ];

        $sequence = Http::sequence();
        foreach ($unpaid as $status) {
            $sequence->push($this->midtransStatus($status));
        }
        Http::fake(['api.sandbox.midtrans.com/*' => $sequence]);

        foreach ($unpaid as $status) {
            $this->actingAs($this->user)
                ->get(route('midtrans.finish', ['order_id' => $this->order->booking_code]))
                ->assertRedirect(route('orders.show', $this->order->booking_code));

            $this->assertSame(OrderStatus::PendingPayment, $this->order->refresh()->status);
        }
    }

    public function test_returning_buyer_gets_tickets_and_queued_manual_proof_is_closed(): void
    {
        $proof = Payment::create(['order_id' => $this->order->id, 'proof_path' => 'payments/x.jpg', 'status' => PaymentStatus::Pending]);
        $this->order->update(['status' => OrderStatus::WaitingVerification]);
        $this->fakeStatus(['transaction_status' => 'settlement']);

        $this->actingAs($this->user)
            ->get(route('midtrans.finish', ['order_id' => $this->order->booking_code]))
            ->assertSessionHas('success');

        $this->assertSame(OrderStatus::Paid, $this->order->refresh()->status);
        $this->assertSame(PaymentStatus::Rejected, $proof->refresh()->status);
    }

    public function test_payment_for_a_closed_order_waits_for_admin_and_rejecting_keeps_order_status(): void
    {
        $this->order->update(['status' => OrderStatus::Expired]);
        $this->fakeStatus(['transaction_status' => 'settlement']);

        $this->postJson(route('midtrans.notification'), $this->notification())->assertOk();

        $this->assertSame(OrderStatus::Expired, $this->order->refresh()->status);
        $this->assertSame(0, $this->order->tickets()->count());
        $payment = $this->order->payments()->sole();
        $this->assertSame(PaymentStatus::Pending, $payment->status);

        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $this->get(route('admin.payments.show', $payment))->assertOk()->assertSee('Dibayar lewat Midtrans');
        $this->post(route('admin.payments.reject', $payment), ['reject_reason' => 'Kuota habis, dana dikembalikan.']);

        $this->assertSame(PaymentStatus::Rejected, $payment->refresh()->status);
        $this->assertSame(OrderStatus::Expired, $this->order->refresh()->status);
    }

    public function test_online_payment_is_hidden_until_server_key_is_configured(): void
    {
        $this->actingAs($this->user);
        $this->get(route('orders.show', $this->order->booking_code))->assertSee('Bayar Online')->assertSee('Mode uji coba');

        config(['services.midtrans.server_key' => null]);
        $this->get(route('orders.show', $this->order->booking_code))->assertOk()->assertDontSee('Bayar Online');
        $this->post(route('orders.midtrans', $this->order->booking_code))->assertNotFound();
        $this->postJson(route('midtrans.notification'), $this->notification())->assertNotFound();
    }

    /**
     * @param  array<string, string>  $overrides
     */
    private function fakeStatus(array $overrides): void
    {
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response($this->midtransStatus($overrides))]);
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function midtransStatus(array $overrides): array
    {
        return $overrides + [
            'status_code' => '200',
            'order_id' => $this->order->booking_code,
            'gross_amount' => '200000.00',
            'transaction_id' => '9aed5972-5b6a-401e-894b-a32c91ed1a3a',
            'payment_type' => 'qris',
            'fraud_status' => 'accept',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function notification(?string $orderId = null): array
    {
        $orderId ??= $this->order->booking_code;

        return [
            'order_id' => $orderId,
            'status_code' => '200',
            'gross_amount' => '200000.00',
            'transaction_status' => 'settlement',
            'signature_key' => hash('sha512', $orderId.'200'.'200000.00'.self::SERVER_KEY),
        ];
    }
}
