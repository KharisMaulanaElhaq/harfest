<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Order;
use App\Models\TicketType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EarlyBirdTicketTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Event $event;

    private TicketType $earlyBird;

    private TicketType $regular;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['role' => UserRole::User]);

        $this->event = Event::create([
            'name' => 'Harfest 2026',
            'description' => 'Test event',
            'venue' => 'Lapangan Utama',
            'event_date' => now()->addMonths(2),
            'status' => EventStatus::OnSale,
        ]);

        $this->earlyBird = TicketType::create([
            'event_id' => $this->event->id,
            'name' => 'Early Bird',
            'description' => 'Harga hemat',
            'price' => 30000,
            'quota' => 2,
            'people_per_ticket' => 1,
            'is_active' => true,
            'sales_end_at' => now()->addWeek(),
        ]);

        $this->regular = TicketType::create([
            'event_id' => $this->event->id,
            'name' => 'Reguler',
            'description' => 'Harga normal',
            'price' => 40000,
            'quota' => 100,
            'people_per_ticket' => 1,
            'is_active' => true,
            'opens_after_ticket_type_id' => $this->earlyBird->id,
        ]);
    }

    public function test_regular_ticket_waits_while_early_bird_is_on_sale(): void
    {
        $this->assertNull($this->earlyBird->saleBlockReason());
        $this->assertSame('waiting_previous', $this->regular->saleBlockReason());

        $response = $this->actingAs($this->user)->post('/orders', [
            'ticket_type_id' => $this->regular->id,
            'quantity' => 1,
        ]);

        $response->assertSessionHasErrors(['ticket_type_id']);
        $this->assertSame(0, Order::count());
    }

    public function test_regular_ticket_opens_once_early_bird_quota_is_used_up(): void
    {
        Order::create([
            'booking_code' => 'HF1-20261218-EB01',
            'event_id' => $this->event->id,
            'user_id' => $this->user->id,
            'ticket_type_id' => $this->earlyBird->id,
            'quantity' => 2,
            'total_price' => 60000,
            'status' => OrderStatus::PendingPayment,
            'expires_at' => now()->addDay(),
        ]);

        $this->assertSame('sold_out', $this->earlyBird->fresh()->saleBlockReason());
        $this->assertNull($this->regular->fresh()->saleBlockReason());

        $this->actingAs($this->user)->post('/orders', [
            'ticket_type_id' => $this->regular->id,
            'quantity' => 1,
        ])->assertSessionHasNoErrors();

        $this->assertSame(40000, Order::where('ticket_type_id', $this->regular->id)->value('total_price'));
    }

    public function test_early_bird_closes_and_regular_opens_after_end_date(): void
    {
        $this->travelTo(now()->addWeek()->addMinute());

        $this->assertSame('ended', $this->earlyBird->fresh()->saleBlockReason());
        $this->assertNull($this->regular->fresh()->saleBlockReason());

        $this->actingAs($this->user)->post('/orders', [
            'ticket_type_id' => $this->earlyBird->id,
            'quantity' => 1,
        ])->assertSessionHasErrors(['ticket_type_id']);

        $this->actingAs($this->user)
            ->get(route('orders.create', $this->earlyBird->id))
            ->assertRedirect(route('tickets.index'));
    }

    public function test_ticket_cannot_be_ordered_before_its_sales_start(): void
    {
        $presale = TicketType::create([
            'event_id' => $this->event->id,
            'name' => 'Presale 2',
            'description' => 'Gelombang berikutnya',
            'price' => 35000,
            'quota' => 10,
            'people_per_ticket' => 1,
            'is_active' => true,
            'sales_start_at' => now()->addDays(3),
        ]);

        $this->actingAs($this->user)->post('/orders', [
            'ticket_type_id' => $presale->id,
            'quantity' => 1,
        ])->assertSessionHasErrors(['ticket_type_id']);

        $this->travelTo(now()->addDays(3)->addMinute());

        $this->actingAs($this->user)->post('/orders', [
            'ticket_type_id' => $presale->id,
            'quantity' => 1,
        ])->assertSessionHasNoErrors();
    }

    public function test_admin_can_save_sales_schedule_and_cannot_link_ticket_from_another_event(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $otherEvent = Event::create([
            'name' => 'Harfest 2027',
            'description' => 'Edisi berikutnya',
            'venue' => 'Lapangan Utama',
            'event_date' => now()->addYear(),
            'status' => EventStatus::Upcoming,
        ]);

        $payload = [
            'event_id' => $otherEvent->id,
            'name' => 'Reguler 2027',
            'description' => 'Harga normal',
            'price' => 40000,
            'quota' => 100,
            'people_per_ticket' => 1,
            'is_active' => 1,
            'sales_start_at' => '2027-01-01T10:00',
            'sales_end_at' => '2027-02-01T23:59',
            'opens_after_ticket_type_id' => $this->earlyBird->id,
        ];

        $this->actingAs($admin)
            ->post(route('admin.ticket-types.store'), $payload)
            ->assertSessionHasErrors(['opens_after_ticket_type_id']);

        $this->actingAs($admin)
            ->post(route('admin.ticket-types.store'), [...$payload, 'event_id' => $this->event->id])
            ->assertRedirect(route('admin.ticket-types.index'));

        $saved = TicketType::where('name', 'Reguler 2027')->firstOrFail();
        $this->assertSame($this->earlyBird->id, $saved->opens_after_ticket_type_id);
        $this->assertSame('2027-01-01 10:00', $saved->sales_start_at->format('Y-m-d H:i'));
    }
}
