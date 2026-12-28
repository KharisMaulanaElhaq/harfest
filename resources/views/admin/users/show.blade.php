<x-admin-layout>
    <x-slot:title>Detail {{ $user->name }} - Harfest Admin</x-slot:title>
    <x-slot:header>Detail Akun Pengguna</x-slot:header>

    @php
        $roleBadgeClass = match ($user->role) {
            \App\Enums\UserRole::Admin => 'bg-hf-yellow-400 text-hf-purple-900 border-hf-purple-950',
            \App\Enums\UserRole::Staff => 'bg-amber-300 text-amber-950 border-hf-purple-950',
            default => 'bg-hf-blue-400 text-hf-purple-900 border-hf-purple-950',
        };
    @endphp

    <div class="space-y-6">

        <!-- Top Actions -->
        <div class="flex items-center justify-between flex-wrap gap-3">
            <a href="{{ route('admin.users.index') }}"
               class="inline-flex items-center gap-2 font-display text-xs sm:text-sm text-hf-purple-900 bg-white hover:bg-slate-50 px-4 py-2 rounded-xl border-2 border-hf-purple-900 shadow-hard-sm">
                <span><x-icon name="arrow-left" class="mr-1.5" /> Kembali ke Daftar Pengguna</span>
            </a>

            <div class="flex items-center gap-2">
                <a href="{{ route('admin.users.edit', $user) }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 bg-hf-yellow-400 hover:bg-hf-yellow-500 text-hf-purple-900 font-display text-xs uppercase rounded-xl border-2 border-hf-purple-900 shadow-hard-sm btn-press">
                    <span><x-icon name="pencil" class="mr-1.5" /> Edit Pengguna</span>
                </a>

                @if (Auth::id() !== $user->id && $user->orders_count === 0)
                    <form action="{{ route('admin.users.destroy', $user) }}" method="POST"
                          onsubmit="return confirm('Hapus pengguna {{ addslashes($user->name) }}?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-4 py-2 bg-rose-500 hover:bg-rose-600 text-white font-display text-xs uppercase rounded-xl border-2 border-hf-purple-900 shadow-hard-sm btn-press cursor-pointer">
                            <span><x-icon name="trash-2" class="mr-1.5" /> Hapus</span>
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <!-- User Header Banner -->
        <div class="bg-hf-purple-900 text-white p-6 rounded-3xl border-4 border-hf-purple-950 shadow-hard flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 rounded-2xl bg-hf-yellow-400 text-hf-purple-900 font-display text-2xl font-black flex items-center justify-center border-3 border-hf-purple-950 shadow-hard-sm shrink-0">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                <div>
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <h2 class="font-display text-2xl text-white tracking-wide">
                            {{ $user->name }}
                        </h2>
                        <span class="px-2.5 py-0.5 text-xs font-display uppercase rounded-lg border-2 {{ $roleBadgeClass }}">
                            {{ $user->role->label() }}
                        </span>
                    </div>
                    <p class="text-sm text-purple-200 font-sans mt-0.5">{{ $user->email }}</p>
                    <p class="text-xs text-purple-300 font-sans">{{ $user->phone }}</p>
                </div>
            </div>

            <div class="text-left sm:text-right font-sans space-y-1">
                <span class="text-xs text-purple-300 block">Terdaftar sejak:</span>
                <span class="font-bold text-sm text-white block">{{ format_wib($user->created_at) }}</span>
                <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $user->email_verified_at ? 'bg-emerald-400 text-emerald-950' : 'bg-purple-800 text-purple-200' }}">
                    {{ $user->email_verified_at ? 'Email Terverifikasi' : 'Belum Verifikasi Email' }}
                </span>
            </div>
        </div>

        <!-- User Order History -->
        <div class="bg-white rounded-3xl border-3 border-hf-purple-900 shadow-hard overflow-hidden">
            <div class="p-5 border-b-2 border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="font-display text-lg text-hf-purple-900 uppercase">
                        Riwayat Pesanan Tiket
                    </h3>
                    <p class="text-xs text-slate-500 font-sans">
                        Total {{ $user->orders_count }} pesanan tercatat atas nama akun ini.
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left font-sans text-xs">
                    <thead class="bg-hf-purple-900 text-white font-display uppercase tracking-wider border-b-2 border-hf-purple-950">
                        <tr>
                            <th class="p-3.5">Kode Booking</th>
                            <th class="p-3.5">Event</th>
                            <th class="p-3.5">Tiket</th>
                            <th class="p-3.5 text-right">Total</th>
                            <th class="p-3.5 text-center">Status</th>
                            <th class="p-3.5">Waktu Pesan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($orders as $order)
                            <tr class="hover:bg-purple-50/40 transition-colors">
                                <td class="p-3.5 font-mono font-bold text-hf-purple-900">
                                    {{ $order->booking_code }}
                                </td>
                                <td class="p-3.5 text-slate-700 font-medium">
                                    {{ $order->event?->name ?? '-' }}
                                </td>
                                <td class="p-3.5 text-slate-700">
                                    <span class="font-bold block">{{ $order->ticketType?->name ?? '-' }}</span>
                                    <span class="text-[11px] text-slate-500">{{ $order->quantity }} paket</span>
                                </td>
                                <td class="p-3.5 text-right font-display font-bold text-hf-purple-900 whitespace-nowrap">
                                    Rp{{ number_format($order->total_price, 0, ',', '.') }}
                                </td>
                                <td class="p-3.5 text-center whitespace-nowrap">
                                    <x-status-badge :status="$order->status" class="!px-2 !py-0.5 !text-[10px]" />
                                </td>
                                <td class="p-3.5 text-slate-500 whitespace-nowrap">
                                    {{ format_wib($order->created_at) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-8 text-center text-slate-400 italic">
                                    Pengguna ini belum memiliki riwayat pesanan tiket.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($orders->hasPages())
                <div class="p-4 border-t-2 border-slate-200 bg-slate-50">
                    {{ $orders->links() }}
                </div>
            @endif
        </div>

    </div>
</x-admin-layout>
