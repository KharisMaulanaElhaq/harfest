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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPaymentSettingTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $staff;

    protected User $user;

    protected Event $event;

    protected TicketType $ticketType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => UserRole::Admin,
            'phone' => '08111222333',
        ]);

        $this->staff = User::factory()->create([
            'role' => UserRole::Staff,
            'phone' => '08111222444',
        ]);

        $this->user = User::factory()->create([
            'role' => UserRole::User,
            'phone' => '081234567890',
        ]);

        $this->event = Event::create([
            'name' => 'Harfest 2026',
            'description' => 'Festival Musik Tahunan',
            'venue' => 'Lapangan Utama',
            'event_date' => now()->addDays(30),
            'status' => EventStatus::OnSale,
        ]);

        $this->ticketType = TicketType::create([
            'event_id' => $this->event->id,
            'name' => 'Umum 1 Orang',
            'description' => 'Tiket untuk 1 orang',
            'price' => 50000,
            'quota' => 50,
            'people_per_ticket' => 1,
            'requires_student_id' => false,
            'is_active' => true,
        ]);
    }

    public function test_only_admin_can_access_and_update_payment_settings(): void
    {
        $this->get(route('admin.payment-settings.edit'))->assertRedirect(route('login'));

        $this->actingAs($this->user)
            ->get(route('admin.payment-settings.edit'))
            ->assertForbidden();

        $this->actingAs($this->staff)
            ->get(route('admin.payment-settings.edit'))
            ->assertForbidden();

        $this->actingAs($this->staff)
            ->put(route('admin.payment-settings.update'), [
                'bank_name' => 'Mandiri',
                'bank_account_number' => '9876543210',
                'bank_account_holder' => 'Bendahara Harfest',
            ])
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->get(route('admin.payment-settings.edit'))
            ->assertOk()
            ->assertSee('Rekening Transfer')
            ->assertSee('QRIS Panitia Harfest');
    }

    public function test_admin_can_update_bank_details_and_upload_qris_image(): void
    {
        Storage::fake('public');

        $qrisFile = UploadedFile::fake()->image('qris-panitia.png', 400, 400);

        $response = $this->actingAs($this->admin)
            ->withSession(['admin_event_id' => $this->event->id])
            ->put(route('admin.payment-settings.update'), [
                'bank_name' => 'Mandiri',
                'bank_account_number' => '9988776655',
                'bank_account_holder' => 'BEM Harfest Official',
                'qris_image' => $qrisFile,
            ]);

        $response->assertRedirect(route('admin.payment-settings.edit'));
        $response->assertSessionHas('success');

        $this->event->refresh();

        $this->assertSame('Mandiri', $this->event->bank_name);
        $this->assertSame('9988776655', $this->event->bank_account_number);
        $this->assertSame('BEM Harfest Official', $this->event->bank_account_holder);
        $this->assertNotNull($this->event->qris_image);
        Storage::disk('public')->assertExists($this->event->qris_image);
    }

    public function test_admin_can_remove_uploaded_qris_image(): void
    {
        Storage::fake('public');

        $oldPath = UploadedFile::fake()->image('old-qris.png', 300, 300)->store('events/qris', 'public');
        $this->event->update(['qris_image' => $oldPath]);

        $response = $this->actingAs($this->admin)
            ->withSession(['admin_event_id' => $this->event->id])
            ->put(route('admin.payment-settings.update'), [
                'bank_name' => 'BCA',
                'bank_account_number' => '1122334455',
                'bank_account_holder' => 'Panitia Harfest',
                'remove_qris' => '1',
            ]);

        $response->assertRedirect(route('admin.payment-settings.edit'));

        $this->event->refresh();
        $this->assertNull($this->event->qris_image);
        Storage::disk('public')->assertMissing($oldPath);
    }

    public function test_order_show_page_displays_updated_event_bank_and_qris(): void
    {
        Storage::fake('public');

        $qrisPath = UploadedFile::fake()->image('qris-baru.png', 300, 300)->store('events/qris', 'public');
        $this->event->update([
            'bank_name' => 'BNI',
            'bank_account_number' => '5544332211',
            'bank_account_holder' => 'Bendahara Harfest 2026',
            'qris_image' => $qrisPath,
        ]);

        $order = Order::create([
            'booking_code' => 'HF-TEST-PAY01',
            'user_id' => $this->user->id,
            'event_id' => $this->event->id,
            'ticket_type_id' => $this->ticketType->id,
            'quantity' => 1,
            'total_price' => 50000,
            'status' => OrderStatus::PendingPayment,
            'expires_at' => now()->addHours(24),
        ]);

        $response = $this->actingAs($this->user)->get(route('orders.show', $order->booking_code));

        $response->assertOk();
        $response->assertSee('Transfer Bank BNI');
        $response->assertSee('5544332211');
        $response->assertSee('Bendahara Harfest 2026');
        $response->assertSee(asset('storage/'.$qrisPath));
    }
}
