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
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $staff;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Admin Utama',
            'email' => 'admin@harfest.test',
            'phone' => '08111111111',
            'role' => UserRole::Admin,
        ]);

        $this->staff = User::factory()->create([
            'name' => 'Staff Gate',
            'email' => 'staff@harfest.test',
            'phone' => '08222222222',
            'role' => UserRole::Staff,
        ]);

        $this->customer = User::factory()->create([
            'name' => 'Pembeli Biasa',
            'email' => 'user@harfest.test',
            'phone' => '08333333333',
            'role' => UserRole::User,
        ]);
    }

    public static function nonAdminRolesProvider(): array
    {
        return [
            'regular user' => [UserRole::User],
            'staff' => [UserRole::Staff],
        ];
    }

    public function test_guest_is_redirected_to_login_when_accessing_user_management(): void
    {
        $this->get(route('admin.users.index'))->assertRedirect(route('login'));
        $this->get(route('admin.users.create'))->assertRedirect(route('login'));
        $this->post(route('admin.users.store'), [])->assertRedirect(route('login'));
    }

    #[DataProvider('nonAdminRolesProvider')]
    public function test_non_admin_cannot_access_user_management_endpoints(UserRole $role): void
    {
        $actor = User::factory()->create(['role' => $role]);

        $this->actingAs($actor)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($actor)->get(route('admin.users.create'))->assertForbidden();
        $this->actingAs($actor)->post(route('admin.users.store'), [
            'name' => 'Illegal Create',
            'email' => 'illegal@harfest.test',
            'phone' => '08123456789',
            'role' => UserRole::Admin->value,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertForbidden();
        $this->actingAs($actor)->get(route('admin.users.show', $this->customer))->assertForbidden();
        $this->actingAs($actor)->get(route('admin.users.edit', $this->customer))->assertForbidden();
        $this->actingAs($actor)->put(route('admin.users.update', $this->customer), [
            'name' => 'Hacked',
            'email' => $this->customer->email,
            'phone' => $this->customer->phone,
            'role' => UserRole::Admin->value,
        ])->assertForbidden();
        $this->actingAs($actor)->delete(route('admin.users.destroy', $this->customer))->assertForbidden();
    }

    public function test_sidebar_shows_user_management_link_only_to_admin(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Kelola Pengguna')
            ->assertSee(route('admin.users.index'));

        $this->actingAs($this->staff)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Kelola Pengguna')
            ->assertDontSee(route('admin.users.index'));
    }

    public function test_admin_can_list_filter_and_search_users(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Admin Utama')
            ->assertSee('Staff Gate')
            ->assertSee('Pembeli Biasa');

        $this->actingAs($this->admin)
            ->get(route('admin.users.index', ['role' => UserRole::Staff->value]))
            ->assertOk()
            ->assertSee('Staff Gate')
            ->assertDontSee('Pembeli Biasa');

        $this->actingAs($this->admin)
            ->get(route('admin.users.index', ['q' => '08333333333']))
            ->assertOk()
            ->assertSee('Pembeli Biasa')
            ->assertDontSee('Staff Gate');
    }

    public function test_admin_can_create_user_staff_and_admin_accounts(): void
    {
        $createView = $this->actingAs($this->admin)->get(route('admin.users.create'));
        $createView->assertOk();

        $response = $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'Petugas Baru',
            'email' => 'PETUGAS.BARU@HARFEST.TEST',
            'phone' => '08555666777',
            'role' => UserRole::Staff->value,
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'is_verified' => '1',
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('success');

        $created = User::where('email', 'petugas.baru@harfest.test')->first();
        $this->assertNotNull($created);
        $this->assertSame('Petugas Baru', $created->name);
        $this->assertSame(UserRole::Staff, $created->role);
        $this->assertNotNull($created->email_verified_at);
        $this->assertTrue(Hash::check('rahasia123', $created->password));
    }

    public function test_staff_can_be_created_on_database_that_predates_the_staff_role(): void
    {
        $migration = require database_path('migrations/2026_12_28_000001_add_staff_to_users_role_column.php');
        $migration->down();
        $this->assertSame(UserRole::User, $this->staff->fresh()->role);

        $migration->up();

        $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'Petugas Baru',
            'email' => 'petugas.baru@harfest.test',
            'phone' => '08555666777',
            'role' => UserRole::Staff->value,
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', ['email' => 'petugas.baru@harfest.test', 'role' => 'staff']);
    }

    public function test_store_user_validates_required_and_unique_fields(): void
    {
        $emptyResponse = $this->actingAs($this->admin)->post(route('admin.users.store'), []);
        $emptyResponse->assertSessionHasErrors(['name', 'email', 'phone', 'role', 'password']);

        $duplicateEmailResponse = $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'Duplikat',
            'email' => $this->staff->email,
            'phone' => '08999999999',
            'role' => UserRole::User->value,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);
        $duplicateEmailResponse->assertSessionHasErrors(['email']);

        $invalidRoleResponse = $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'Invalid Role',
            'email' => 'invalid-role@harfest.test',
            'phone' => '08999999999',
            'role' => 'superadmin',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);
        $invalidRoleResponse->assertSessionHasErrors(['role']);
    }

    public function test_admin_can_view_user_details_and_order_history(): void
    {
        $event = Event::create([
            'name' => 'Harfest 2026',
            'description' => 'Konser Kampus',
            'venue' => 'Lapangan Utama',
            'event_date' => now()->addMonth(),
            'status' => EventStatus::OnSale,
        ]);

        $ticketType = TicketType::create([
            'event_id' => $event->id,
            'name' => 'Presale 1',
            'description' => 'Tiket Presale',
            'price' => 50000,
            'quota' => 100,
            'people_per_ticket' => 1,
            'requires_student_id' => false,
            'is_active' => true,
        ]);

        Order::create([
            'booking_code' => 'HF-USER-001',
            'user_id' => $this->customer->id,
            'event_id' => $event->id,
            'ticket_type_id' => $ticketType->id,
            'quantity' => 1,
            'total_price' => 50000,
            'status' => OrderStatus::Paid,
            'expires_at' => now()->addDay(),
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.users.show', $this->customer))
            ->assertOk()
            ->assertSee('Pembeli Biasa')
            ->assertSee('HF-USER-001')
            ->assertSee('Presale 1');
    }

    public function test_admin_can_update_user_role_and_optional_password(): void
    {
        $originalPasswordHash = $this->customer->password;

        $this->actingAs($this->admin)
            ->get(route('admin.users.edit', $this->customer))
            ->assertOk();

        // Update without password change, promote User -> Staff
        $response = $this->actingAs($this->admin)->put(route('admin.users.update', $this->customer), [
            'name' => 'Pembeli Naik Jabatan',
            'email' => $this->customer->email,
            'phone' => '08444444444',
            'role' => UserRole::Staff->value,
            'is_verified' => '1',
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('success');

        $this->customer->refresh();
        $this->assertSame('Pembeli Naik Jabatan', $this->customer->name);
        $this->assertSame('08444444444', $this->customer->phone);
        $this->assertSame(UserRole::Staff, $this->customer->role);
        $this->assertSame($originalPasswordHash, $this->customer->password);

        // Update with new password
        $this->actingAs($this->admin)->put(route('admin.users.update', $this->customer), [
            'name' => 'Pembeli Naik Jabatan',
            'email' => $this->customer->email,
            'phone' => '08444444444',
            'role' => UserRole::Admin->value,
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
            'is_verified' => '1',
        ])->assertRedirect(route('admin.users.index'));

        $this->customer->refresh();
        $this->assertSame(UserRole::Admin, $this->customer->role);
        $this->assertTrue(Hash::check('newsecret123', $this->customer->password));
    }

    public function test_admin_cannot_demote_self(): void
    {
        $response = $this->actingAs($this->admin)
            ->from(route('admin.users.edit', $this->admin))
            ->put(route('admin.users.update', $this->admin), [
                'name' => $this->admin->name,
                'email' => $this->admin->email,
                'phone' => $this->admin->phone,
                'role' => UserRole::Staff->value,
            ]);

        $response->assertRedirect(route('admin.users.edit', $this->admin));
        $response->assertSessionHas('error');

        $this->admin->refresh();
        $this->assertSame(UserRole::Admin, $this->admin->role);
    }

    public function test_admin_can_delete_user_without_orders_but_cannot_delete_self_or_user_with_orders(): void
    {
        // Cannot delete self
        $selfDelete = $this->actingAs($this->admin)
            ->from(route('admin.users.index'))
            ->delete(route('admin.users.destroy', $this->admin));

        $selfDelete->assertRedirect(route('admin.users.index'));
        $selfDelete->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);

        // Cannot delete user with orders
        $event = Event::create([
            'name' => 'Harfest 2026',
            'description' => 'Konser Kampus',
            'venue' => 'Lapangan Utama',
            'event_date' => now()->addMonth(),
            'status' => EventStatus::OnSale,
        ]);

        $ticketType = TicketType::create([
            'event_id' => $event->id,
            'name' => 'Reguler',
            'description' => 'Tiket Reguler',
            'price' => 40000,
            'quota' => 50,
            'people_per_ticket' => 1,
            'requires_student_id' => false,
            'is_active' => true,
        ]);

        Order::create([
            'booking_code' => 'HF-KEEP-USER',
            'user_id' => $this->customer->id,
            'event_id' => $event->id,
            'ticket_type_id' => $ticketType->id,
            'quantity' => 1,
            'total_price' => 40000,
            'status' => OrderStatus::PendingPayment,
            'expires_at' => now()->addDay(),
        ]);

        $withOrdersDelete = $this->actingAs($this->admin)
            ->from(route('admin.users.index'))
            ->delete(route('admin.users.destroy', $this->customer));

        $withOrdersDelete->assertRedirect(route('admin.users.index'));
        $withOrdersDelete->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $this->customer->id]);

        // Can delete staff without orders
        $staffDelete = $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $this->staff));

        $staffDelete->assertRedirect(route('admin.users.index'));
        $staffDelete->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $this->staff->id]);
    }

    public function test_flash_notifications_auto_hide_after_three_seconds(): void
    {
        $adminResponse = $this->actingAs($this->admin)
            ->withSession(['success' => 'Data tersimpan', 'error' => 'Terjadi kesalahan'])
            ->get(route('admin.users.index'));

        $adminResponse->assertOk();
        $adminResponse->assertSee('Data tersimpan');
        $adminResponse->assertSee('Terjadi kesalahan');
        $adminResponse->assertSee('setTimeout(() => show = false, 3000)', false);

        $appResponse = $this->actingAs($this->customer)
            ->withSession(['success' => 'Berhasil', 'error' => 'Gagal'])
            ->get(route('profile.edit'));

        $appResponse->assertOk();
        $appResponse->assertSee('Berhasil');
        $appResponse->assertSee('Gagal');
        $appResponse->assertSee('setTimeout(() => show = false, 3000)', false);

        auth()->logout();

        $loginResponse = $this->withSession(['status' => 'Kata sandi direset'])
            ->get(route('login'));

        $loginResponse->assertOk();
        $loginResponse->assertSee('Kata sandi direset');
        $loginResponse->assertSee('setTimeout(() => show = false, 3000)', false);
    }
}
