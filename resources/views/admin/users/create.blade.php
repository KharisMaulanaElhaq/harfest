<x-admin-layout>
    <x-slot:title>Tambah Pengguna - Harfest Admin</x-slot:title>
    <x-slot:header>Tambah Pengguna Baru</x-slot:header>

    <div class="max-w-2xl space-y-6">

        <div class="flex items-center justify-between">
            <a href="{{ route('admin.users.index') }}"
               class="inline-flex items-center gap-2 font-display text-xs text-hf-purple-900 bg-white hover:bg-slate-50 px-4 py-2 rounded-xl border-2 border-hf-purple-900 shadow-hard-sm">
                <span><x-icon name="arrow-left" class="mr-1.5" /> Kembali ke Daftar Pengguna</span>
            </a>
        </div>

        <div class="bg-white rounded-3xl border-3 border-hf-purple-900 shadow-hard p-6 sm:p-8">
            <form action="{{ route('admin.users.store') }}" method="POST" class="space-y-5">
                @csrf

                <!-- Name -->
                <div>
                    <label for="name" class="block font-display text-xs uppercase tracking-wider text-hf-purple-900 mb-1">
                        Nama Lengkap <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" required
                           placeholder="Contoh: Budi Santoso"
                           class="w-full px-3.5 py-2.5 rounded-xl border-2 border-hf-purple-900 font-sans text-sm focus:outline-none focus:ring-2 focus:ring-hf-yellow-400">
                    @error('name') <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Email & Phone -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="email" class="block font-display text-xs uppercase tracking-wider text-hf-purple-900 mb-1">
                            Alamat Email <span class="text-rose-500">*</span>
                        </label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" required
                               placeholder="nama@harfest.test"
                               class="w-full px-3.5 py-2.5 rounded-xl border-2 border-hf-purple-900 font-sans text-sm focus:outline-none focus:ring-2 focus:ring-hf-yellow-400">
                        @error('email') <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="phone" class="block font-display text-xs uppercase tracking-wider text-hf-purple-900 mb-1">
                            Nomor HP / WhatsApp <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" id="phone" name="phone" value="{{ old('phone') }}" required
                               placeholder="081234567890"
                               class="w-full px-3.5 py-2.5 rounded-xl border-2 border-hf-purple-900 font-sans text-sm focus:outline-none focus:ring-2 focus:ring-hf-yellow-400">
                        @error('phone') <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <!-- Role -->
                <div>
                    <label for="role" class="block font-display text-xs uppercase tracking-wider text-hf-purple-900 mb-1">
                        Role Hak Akses <span class="text-rose-500">*</span>
                    </label>
                    <select id="role" name="role" required
                            class="w-full px-3.5 py-2.5 rounded-xl border-2 border-hf-purple-900 font-sans text-sm focus:outline-none focus:ring-2 focus:ring-hf-yellow-400 bg-white">
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}" {{ old('role', \App\Enums\UserRole::User->value) === $role->value ? 'selected' : '' }}>
                                {{ $role->label() }}
                            </option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-slate-500 mt-1.5 leading-relaxed">
                        <strong>Pengguna:</strong> Pemesanan tiket publik. &bull;
                        <strong>Staff:</strong> Dashboard, pesanan, &amp; scanner check-in. &bull;
                        <strong>Admin:</strong> Akses penuh seluruh sistem.
                    </p>
                    @error('role') <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Password & Confirmation -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="password" class="block font-display text-xs uppercase tracking-wider text-hf-purple-900 mb-1">
                            Kata Sandi <span class="text-rose-500">*</span>
                        </label>
                        <input type="password" id="password" name="password" required autocomplete="new-password"
                               placeholder="Minimal 8 karakter"
                               class="w-full px-3.5 py-2.5 rounded-xl border-2 border-hf-purple-900 font-sans text-sm focus:outline-none focus:ring-2 focus:ring-hf-yellow-400">
                        @error('password') <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block font-display text-xs uppercase tracking-wider text-hf-purple-900 mb-1">
                            Konfirmasi Kata Sandi <span class="text-rose-500">*</span>
                        </label>
                        <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"
                               placeholder="Ulangi kata sandi"
                               class="w-full px-3.5 py-2.5 rounded-xl border-2 border-hf-purple-900 font-sans text-sm focus:outline-none focus:ring-2 focus:ring-hf-yellow-400">
                    </div>
                </div>

                <!-- Email Verification Toggle -->
                <div class="p-4 bg-hf-yellow-400/20 rounded-2xl border-2 border-hf-yellow-400 flex items-center gap-3">
                    <input type="checkbox" id="is_verified" name="is_verified" value="1" {{ old('is_verified', '1') ? 'checked' : '' }}
                           class="w-5 h-5 rounded text-hf-purple-900 focus:ring-hf-yellow-400 border-2 border-hf-purple-900">
                    <label for="is_verified" class="text-xs font-sans text-hf-purple-900 font-black cursor-pointer">
                        Tandai email langsung terverifikasi
                    </label>
                </div>

                <div class="pt-4 flex items-center gap-3">
                    <button type="submit"
                            class="px-6 py-3 bg-hf-yellow-400 hover:bg-hf-yellow-500 text-hf-purple-900 font-display text-sm uppercase rounded-2xl border-3 border-hf-purple-900 shadow-hard btn-press cursor-pointer">
                        <x-icon name="plus" class="mr-1.5" /> Simpan Pengguna
                    </button>
                    <a href="{{ route('admin.users.index') }}" class="px-4 py-3 text-xs font-display text-slate-500 hover:text-slate-800">
                        Batal
                    </a>
                </div>
            </form>
        </div>

    </div>
</x-admin-layout>
