<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Display a listing of users with role filters, search, and summary counts.
     */
    public function index(Request $request): View
    {
        $allowedRoles = array_merge(['all'], array_map(fn (UserRole $role) => $role->value, UserRole::cases()));
        $requestedRole = (string) $request->query('role', 'all');
        $roleFilter = in_array($requestedRole, $allowedRoles, true) ? $requestedRole : 'all';
        $search = trim((string) $request->query('q', ''));

        $query = User::query()->withCount('orders')->latest();

        if ($roleFilter !== 'all') {
            $query->where('role', $roleFilter);
        }

        if ($search !== '') {
            $query->where(function ($subQuery) use ($search) {
                $subQuery->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate(15)->withQueryString();

        $roleCounts = User::query()
            ->selectRaw('role, COUNT(*) as aggregate')
            ->groupBy('role')
            ->pluck('aggregate', 'role');

        $stats = [
            'total' => (int) $roleCounts->sum(),
            'admin' => (int) ($roleCounts[UserRole::Admin->value] ?? 0),
            'staff' => (int) ($roleCounts[UserRole::Staff->value] ?? 0),
            'user' => (int) ($roleCounts[UserRole::User->value] ?? 0),
        ];

        return view('admin.users.index', [
            'users' => $users,
            'roleFilter' => $roleFilter,
            'search' => $search,
            'stats' => $stats,
            'roles' => UserRole::cases(),
        ]);
    }

    /**
     * Show the form for creating a new user.
     */
    public function create(): View
    {
        return view('admin.users.create', [
            'roles' => UserRole::cases(),
        ]);
    }

    /**
     * Store a newly created user in storage.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = new User([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
        ]);
        $user->role = UserRole::from($validated['role']);
        $user->email_verified_at = $request->boolean('is_verified') ? now() : null;
        $user->save();

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Pengguna [{$user->name}] ({$user->role->label()}) berhasil ditambahkan!");
    }

    /**
     * Display the specified user details and order history.
     */
    public function show(User $user): View
    {
        $user->loadCount('orders');

        $orders = $user->orders()
            ->with(['event', 'ticketType'])
            ->latest()
            ->paginate(10);

        return view('admin.users.show', compact('user', 'orders'));
    }

    /**
     * Show the form for editing the specified user.
     */
    public function edit(User $user): View
    {
        return view('admin.users.edit', [
            'user' => $user,
            'roles' => UserRole::cases(),
        ]);
    }

    /**
     * Update the specified user in storage.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();
        $newRole = UserRole::from($validated['role']);

        if ($user->id === $request->user()->id && $newRole !== UserRole::Admin) {
            return back()
                ->withInput()
                ->with('error', 'Anda tidak dapat menurunkan role akun Anda sendiri.');
        }

        if ($user->isAdmin() && $newRole !== UserRole::Admin && User::where('role', UserRole::Admin)->count() <= 1) {
            return back()
                ->withInput()
                ->with('error', 'Tidak dapat mengubah role admin terakhir yang tersisa di sistem.');
        }

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
        ]);

        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->role = $newRole;
        $user->email_verified_at = $request->boolean('is_verified')
            ? ($user->email_verified_at ?? now())
            : null;

        $user->save();

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Data pengguna [{$user->name}] berhasil diperbarui!");
    }

    /**
     * Remove the specified user from storage.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if ($user->isAdmin() && User::where('role', UserRole::Admin)->count() <= 1) {
            return back()->with('error', 'Tidak dapat menghapus admin terakhir yang tersisa di sistem.');
        }

        if ($user->orders()->exists()) {
            return back()->with('error', 'Pengguna tidak dapat dihapus karena sudah memiliki riwayat pesanan.');
        }

        $deletedName = $user->name;
        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Pengguna [{$deletedName}] berhasil dihapus.");
    }
}
