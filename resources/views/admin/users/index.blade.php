<x-admin-layout>
    <x-slot:title>Kelola Pengguna - Harfest Admin</x-slot:title>
    <x-slot:header>Manajemen Pengguna</x-slot:header>

    <div class="space-y-6">

        <!-- Role Summary Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
            <div class="p-4 sm:p-5 bg-white rounded-3xl border-3 border-hf-purple-900 shadow-hard flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-display uppercase tracking-wider text-slate-500">Total Akun</span>
                    <span class="w-9 h-9 rounded-2xl bg-hf-yellow-400 text-hf-purple-900 flex items-center justify-center border-2 border-hf-purple-900 shadow-hard-sm text-lg">
                        <x-icon name="users" />
                    </span>
                </div>
                <div class="mt-3">
                    <span class="font-display text-2xl sm:text-3xl text-hf-purple-900 font-black block tracking-tight">
                        {{ number_format($stats['total'], 0, ',', '.') }}
                    </span>
                    <span class="text-[11px] text-slate-500 font-sans">Semua pengguna terdaftar</span>
                </div>
            </div>

            <div class="p-4 sm:p-5 bg-white rounded-3xl border-3 border-hf-purple-900 shadow-hard flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-display uppercase tracking-wider text-slate-500">Admin</span>
                    <span class="w-9 h-9 rounded-2xl bg-hf-purple-900 text-hf-yellow-400 flex items-center justify-center border-2 border-hf-purple-950 shadow-hard-sm text-lg">
                        <x-icon name="shield" />
                    </span>
                </div>
                <div class="mt-3">
                    <span class="font-display text-2xl sm:text-3xl text-hf-purple-900 font-black block tracking-tight">
                        {{ number_format($stats['admin'], 0, ',', '.') }}
                    </span>
                    <span class="text-[11px] text-purple-700 font-sans font-medium">Akses penuh sistem</span>
                </div>
            </div>

            <div class="p-4 sm:p-5 bg-white rounded-3xl border-3 border-hf-purple-900 shadow-hard flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-display uppercase tracking-wider text-slate-500">Staff</span>
                    <span class="w-9 h-9 rounded-2xl bg-amber-400 text-amber-950 flex items-center justify-center border-2 border-hf-purple-900 shadow-hard-sm text-lg">
                        <x-icon name="id-card" />
                    </span>
                </div>
                <div class="mt-3">
                    <span class="font-display text-2xl sm:text-3xl text-amber-900 font-black block tracking-tight">
                        {{ number_format($stats['staff'], 0, ',', '.') }}
                    </span>
                    <span class="text-[11px] text-amber-700 font-sans font-medium">Petugas operasional & check-in</span>
                </div>
            </div>

            <div class="p-4 sm:p-5 bg-white rounded-3xl border-3 border-hf-purple-900 shadow-hard flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-display uppercase tracking-wider text-slate-500">Pengguna</span>
                    <span class="w-9 h-9 rounded-2xl bg-hf-blue-400 text-hf-purple-900 flex items-center justify-center border-2 border-hf-purple-900 shadow-hard-sm text-lg">
                        <x-icon name="ticket" />
                    </span>
                </div>
                <div class="mt-3">
                    <span class="font-display text-2xl sm:text-3xl text-hf-purple-900 font-black block tracking-tight">
                        {{ number_format($stats['user'], 0, ',', '.') }}
                    </span>
                    <span class="text-[11px] text-sky-700 font-sans font-medium">Pembeli tiket konser</span>
                </div>
            </div>
        </div>

        <!-- Top Search, Filter, and Create Bar -->
        <div class="bg-white p-5 rounded-3xl border-3 border-hf-purple-900 shadow-hard-sm space-y-4">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <h2 class="font-display text-xl text-hf-purple-900 uppercase">
                        Daftar Pengguna Sistem
                    </h2>
                    <p class="text-xs text-slate-500 font-sans mt-0.5">
                        Kelola akun pengguna, petugas staff, dan administrator. Hanya dapat diakses oleh Admin.
                    </p>
                </div>

                <div class="flex items-center gap-3 flex-wrap">
                    <!-- Quick Role Filter Tabs -->
                    <div class="flex items-center gap-1 p-1 bg-slate-100 rounded-xl border border-slate-300 text-xs font-display">
                        <a href="{{ route('admin.users.index', array_filter(['role' => 'all', 'q' => $search])) }}"
                           class="px-3 py-1.5 rounded-lg transition-colors {{ $roleFilter === 'all' ? 'bg-hf-purple-900 text-hf-yellow-400 shadow-xs' : 'text-slate-600 hover:text-hf-purple-900' }}">
                            Semua
                        </a>
                        @foreach ($roles as $role)
                            <a href="{{ route('admin.users.index', array_filter(['role' => $role->value, 'q' => $search])) }}"
                               class="px-3 py-1.5 rounded-lg transition-colors {{ $roleFilter === $role->value ? 'bg-hf-purple-900 text-hf-yellow-400 shadow-xs' : 'text-slate-600 hover:text-hf-purple-900' }}">
                                {{ $role->label() }}
                            </a>
                        @endforeach
                    </div>

                    <a href="{{ route('admin.users.create') }}"
                       class="inline-flex items-center gap-2 px-5 py-2.5 bg-hf-yellow-400 hover:bg-hf-yellow-500 text-hf-purple-900 font-display text-xs uppercase rounded-xl border-2 border-hf-purple-900 shadow-hard-sm btn-press cursor-pointer">
                        <x-icon name="plus" />
                        <span>Tambah Pengguna</span>
                    </a>
                </div>
            </div>

            <!-- Search Controls -->
            <form method="GET" action="{{ route('admin.users.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 pt-1">
                <input type="hidden" name="role" value="{{ $roleFilter }}">

                <div class="sm:col-span-9">
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <x-icon name="search" />
                        </span>
                        <input type="text"
                               name="q"
                               value="{{ $search }}"
                               placeholder="Cari nama, alamat email, atau nomor telepon..."
                               class="w-full pl-10 pr-4 py-2.5 rounded-xl border-2 border-slate-300 font-sans text-xs focus:outline-none focus:border-hf-purple-900">
                    </div>
                </div>

                <div class="sm:col-span-3 flex gap-2">
                    <button type="submit"
                            class="flex-1 py-2.5 px-4 bg-hf-yellow-400 text-hf-purple-900 font-display text-xs uppercase rounded-xl border-2 border-hf-purple-900 hover:bg-hf-yellow-500 cursor-pointer">
                        Cari
                    </button>
                    @if ($search !== '' || $roleFilter !== 'all')
                        <a href="{{ route('admin.users.index') }}"
                           class="py-2.5 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 font-display text-xs uppercase rounded-xl border-2 border-slate-300 flex items-center justify-center">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Users Table Card -->
        <div class="bg-white rounded-3xl border-3 border-hf-purple-900 shadow-hard overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left font-sans text-xs">
                    <thead class="bg-hf-purple-900 text-white font-display uppercase tracking-wider border-b-2 border-hf-purple-950">
                        <tr>
                            <th class="p-3.5">Pengguna</th>
                            <th class="p-3.5">Kontak</th>
                            <th class="p-3.5 text-center">Role</th>
                            <th class="p-3.5 text-center">Verifikasi</th>
                            <th class="p-3.5 text-center">Pesanan</th>
                            <th class="p-3.5">Terdaftar</th>
                            <th class="p-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($users as $listedUser)
                            @php
                                $roleBadgeClass = match ($listedUser->role) {
                                    \App\Enums\UserRole::Admin => 'bg-hf-purple-900 text-hf-yellow-400 border-hf-purple-950',
                                    \App\Enums\UserRole::Staff => 'bg-amber-300 text-amber-950 border-hf-purple-900',
                                    default => 'bg-hf-blue-400 text-hf-purple-900 border-hf-purple-900',
                                };
                                $avatarBgClass = match ($listedUser->role) {
                                    \App\Enums\UserRole::Admin => 'bg-hf-purple-900 text-hf-yellow-400',
                                    \App\Enums\UserRole::Staff => 'bg-amber-400 text-amber-950',
                                    default => 'bg-hf-yellow-400 text-hf-purple-900',
                                };
                            @endphp
                            <tr class="hover:bg-purple-50/40 transition-colors">
                                <td class="p-3.5">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-xl {{ $avatarBgClass }} border-2 border-hf-purple-900 font-display text-sm font-bold flex items-center justify-center shrink-0">
                                            {{ strtoupper(substr($listedUser->name, 0, 1)) }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5">
                                                <strong class="font-bold text-slate-900 truncate block max-w-[180px]">
                                                    {{ $listedUser->name }}
                                                </strong>
                                                @if (Auth::id() === $listedUser->id)
                                                    <span class="px-1.5 py-0.5 bg-hf-pink-500 text-white font-display text-[9px] uppercase rounded-md">
                                                        Anda
                                                    </span>
                                                @endif
                                            </div>
                                            <span class="text-[11px] text-slate-400 font-mono">#{{ $listedUser->id }}</span>
                                        </div>
                                    </div>
                                </td>

                                <td class="p-3.5">
                                    <span class="text-slate-800 font-medium block">{{ $listedUser->email }}</span>
                                    <span class="text-slate-500 text-[11px] block">{{ $listedUser->phone }}</span>
                                </td>

                                <td class="p-3.5 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 text-[10px] font-display uppercase tracking-wider rounded-lg border-2 shadow-hard-sm {{ $roleBadgeClass }}">
                                        {{ $listedUser->role->label() }}
                                    </span>
                                </td>

                                <td class="p-3.5 text-center whitespace-nowrap">
                                    @if ($listedUser->email_verified_at)
                                        <span class="px-2.5 py-0.5 bg-emerald-100 text-emerald-800 border border-emerald-300 rounded-full font-bold text-[10px]">
                                            <x-icon name="check" class="mr-1.5" /> Terverifikasi
                                        </span>
                                    @else
                                        <span class="px-2.5 py-0.5 bg-slate-100 text-slate-500 border border-slate-300 rounded-full font-bold text-[10px]">
                                            Belum
                                        </span>
                                    @endif
                                </td>

                                <td class="p-3.5 text-center">
                                    <span class="font-display text-sm font-bold text-hf-purple-900">
                                        {{ $listedUser->orders_count }}
                                    </span>
                                </td>

                                <td class="p-3.5 text-slate-500 whitespace-nowrap text-xs">
                                    {{ format_wib($listedUser->created_at) }}
                                </td>

                                <td class="p-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <a href="{{ route('admin.users.show', $listedUser) }}"
                                           class="px-2.5 py-1 bg-purple-100 hover:bg-purple-200 text-hf-purple-900 font-display text-[11px] uppercase rounded-lg border border-purple-300">
                                            Detail
                                        </a>

                                        <a href="{{ route('admin.users.edit', $listedUser) }}"
                                           class="px-2.5 py-1 bg-hf-yellow-400 hover:bg-hf-yellow-500 text-hf-purple-900 font-display text-[11px] uppercase rounded-lg border border-hf-purple-900">
                                            Edit
                                        </a>

                                        @if (Auth::id() !== $listedUser->id && $listedUser->orders_count === 0)
                                            <form action="{{ route('admin.users.destroy', $listedUser) }}" method="POST"
                                                  onsubmit="return confirm('Hapus pengguna {{ addslashes($listedUser->name) }} ({{ $listedUser->role->label() }})?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="px-2.5 py-1 bg-rose-100 hover:bg-rose-200 text-rose-700 font-display text-[11px] uppercase rounded-lg border border-rose-300 cursor-pointer">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="p-10 text-center text-slate-400 italic font-sans">
                                    Tidak ada pengguna yang cocok dengan kriteria pencarian.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div class="p-4 border-t-2 border-slate-200 bg-slate-50">
                    {{ $users->links() }}
                </div>
            @endif
        </div>

    </div>
</x-admin-layout>
