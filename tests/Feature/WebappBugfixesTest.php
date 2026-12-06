<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\TicketType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebappBugfixesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private User $admin;
    private Event $closedWindowEvent;
    private TicketType $ticketType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'role' => UserRole::User,
        ]);

        $this->admin = User::factory()->create([
            'role' => UserRole::Admin,
        ]);

        $this->closedWindowEvent = Event::create([
            'name' => 'Harfest Closed Window',
            'description' => 'Event with closed sales window',
            'venue' => 'Lapangan Utama',
            'event_date' => now()->subDay(),
            'status' => EventStatus::OnSale,
            'sales_open_at' => now()->subMonths(2),
            'sales_close_at' => now()->subDays(2),
        ]);

        $this->ticketType = TicketType::create([
            'event_id' => $this->closedWindowEvent->id,
            'name' => 'Tiket Umum',
            'description' => 'Tiket umum reguler',
            'price' => 40000,
            'quota' => 50,
            'people_per_ticket' => 1,
            'requires_student_id' => false,
            'is_active' => true,
        ]);
    }

    public function test_landing_page_does_not_contain_invalid_svg_viewbox(): void
    {
        $futureEvent = Event::create([
            'name' => 'Harfest Future',
            'description' => 'Event aktif',
            'venue' => 'Lapangan Utama',
            'event_date' => now()->addMonth(),
            'status' => EventStatus::OnSale,
            'sales_open_at' => now()->subDay(),
            'sales_close_at' => now()->addWeeks(3),
        ]);

        TicketType::create([
            'event_id' => $futureEvent->id,
            'name' => 'Tiket Aktif',
            'description' => 'Tiket aktif',
            'price' => 50000,
            'quota' => 20,
            'people_per_ticket' => 1,
            'requires_student_id' => false,
            'is_active' => true,
        ]);

        $this->closedWindowEvent->update(['status' => EventStatus::Finished]);

        $guestHtml = $this->get('/')->assertStatus(200)->getContent();
        $this->assertStringNotContainsString('viewBox="0 20 20"', $guestHtml);

        $authHtml = $this->actingAs($this->user)->get('/')->assertStatus(200)->getContent();
        $this->assertStringNotContainsString('viewBox="0 20 20"', $authHtml);
    }

    public function test_order_create_redirects_with_error_when_event_sales_closed(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('orders.create', $this->ticketType->id));

        $response->assertRedirect(route('tickets.index'));
        $response->assertSessionHas('error');
    }

    public function test_order_create_page_displays_validation_errors_on_redirect_back(): void
    {
        $openEvent = Event::create([
            'name' => 'Harfest Open',
            'description' => 'Event terbuka',
            'venue' => 'Lapangan Utama',
            'event_date' => now()->addMonth(),
            'status' => EventStatus::OnSale,
            'sales_open_at' => now()->subDay(),
            'sales_close_at' => now()->addWeeks(3),
        ]);

        $openTicket = TicketType::create([
            'event_id' => $openEvent->id,
            'name' => 'Tiket Open',
            'description' => 'Tiket open',
            'price' => 40000,
            'quota' => 5,
            'people_per_ticket' => 1,
            'requires_student_id' => false,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->user)
            ->from(route('orders.create', $openTicket->id))
            ->followingRedirects()
            ->post('/orders', [
                'ticket_type_id' => $openTicket->id,
                'quantity' => 8,
            ]);

        $response->assertStatus(200);
        $response->assertSee('Pesanan tidak dapat diproses:');
        $response->assertSee('Sisa kuota tidak mencukupi');
    }

    public function test_landing_and_tickets_pages_hide_buy_links_when_sales_window_closed(): void
    {
        $this->actingAs($this->user)
            ->get('/')
            ->assertStatus(200)
            ->assertDontSee(route('orders.create', $this->ticketType->id));

        $this->actingAs($this->user)
            ->get('/tickets')
            ->assertStatus(200)
            ->assertDontSee(route('orders.create', $this->ticketType->id));
    }

    public function test_guest_layout_clips_horizontal_overflow_and_no_duplicate_title_suffix(): void
    {
        $loginHtml = $this->get('/login')->assertStatus(200)->getContent();
        $this->assertMatchesRegularExpression('/<html[^>]*overflow-x-hidden/', $loginHtml);

        $homeHtml = $this->get('/')->assertStatus(200)->getContent();
        $this->assertStringNotContainsString('- Harfest - Harfest', $homeHtml);

        $adminHtml = $this->actingAs($this->admin)->get('/admin')->assertStatus(200)->getContent();
        $this->assertStringNotContainsString('- Harfest Admin - Harfest Admin', $adminHtml);
    }
}
