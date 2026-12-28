<x-admin-layout>
    <x-slot:title>Edit {{ $user->name }} - Harfest Admin</x-slot:title>
    <x-slot:header>Edit Pengguna</x-slot:header>

    <div class="max-w-2xl space-y-6">

        <div class="flex items-center justify-between flex-wrap gap-3">
            <a href="{{ route('admin.users.index') }}"
               class="inline-flex items-center gap-2 font-display text-xs text-hf-purple-900 bg-white hover:bg-slate-50 px-4 py-2 rounded-xl border-2 border-hf-purple-900 shadow-hard-sm">
                <span><x-icon name="arrow-left" class="mr-1.5" /> Kembali ke Daftar Pengguna</span>
            </a>

            <a href="{{ route('admin.users.show', $user) }}"
               class="inline-flex items-center gap-2 font-display text-xs text-hf-purple-900 bg-purple-100 hover:bg-purple-200 px-4 py-2 rounded-xl border-2 border-purple-300">
                <span><x-icon name="eye" class="mr-1.5" /> Lihat Detail Akun</span>
            </a>
        </div>

        <div class="bg-white rounded-3xl border-3 border-hf-purple-900 shadow-hard p-6 sm:p-8">
            <form action="{{ route('admin.users.update', $user) }}" method="POST" class="space-y-5">
                @csrf
                @method('PUT')

                <!-- Name -->
                <div>
                    <label for="name" class="block font-display text-xs uppercase tracking-wider text-hf-purple-900 mb-1">
                        Nama Lengkap <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl border-2 border-hf-purple-900 font-sans text-sm focus:outline-none focus:ring-2 focus:ring-hf-yellow-400">
                    @error('name') <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Email & Phone -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="email" class="block font-display text-xs uppercase tracking-wider text-hf-purple-900 mb-1">
                            Alamat Email <span class="text-rose-500">*</span>
                        </label>
                        <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required
                               class="w-full px-3.5 py-2.5 rounded-xl border-2 border-hf-purple-900 font-sans text-sm focus:outline-none focus:ring-2 focus:ring-hf-yellow-400">
                        @error('email') <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="phone" class="block font-display text-xs uppercase tracking-wider text-hf-purple-900 mb-1">
                            Nomor HP / WhatsApp <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" required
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
                            <option value="{{ $role->value }}" {{ old('role', $user->role->value) === $role->value ? 'selected' : '' }}>
                                {{ $role->label() }}
                            </option>
                        @endforeach
                    </select>
                    @if (Auth::id() === $user->id)
                        <p class="text-[11px] text-amber-700 font-bold mt-1.5">
                            <x-icon name="triangle-alert" class="mr-1.5" /> Ini adalah akun Anda sendiri. Role Admin Anda tidak dapat diturunkan.
                        </p>
                    @endif
                    @error('role') <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Optional Password Reset -->
                <div class="p-4 bg-slate-50 rounded-2xl border-2 border-slate-200 space-y-4">
                    <div>
                        <h3 class="font-display text-xs uppercase tracking-wider text-hf-purple-900">
                            Ubah Kata Sandi (Opsional)
                        </h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            Kosongkan kolom di bawah jika tidak ingin mengganti kata sandi pengguna.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="password" class="block font-display text-xs uppercase tracking-wider text-hf-purple-900 mb-1">
                                Kata Sandi Baru
                            </label>
                            <input type="password" id="password" name="password" autocomplete="new-password"
                                   placeholder="••••••••"
                                   class="w-full px-3.5 py-2.5 rounded-xl border-2 border-hf-purple-900 font-sans text-sm bg-white focus:outline-none focus:ring-2 focus:ring-hf-yellow-400">
                            @error('password') <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="password_confirmation" class="block font-display text-xs uppercase tracking-wider text-hf-purple-900 mb-1">
                                Konfirmasi Kata Sandi
                            </label>
                            <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password"
                                   placeholder="••••••••"
                                   class="w-full px-3.5 py-2.5 rounded-xl border-2 border-hf-purple-900 font-sans text-sm bg-white focus:outline-none focus:ring-2 focus:ring-hf-yellow-400">
                        </div>
                    </div>
                </div>

                <!-- Email Verification Toggle -->
                <div class="p-4 bg-hf-yellow-400/20 rounded-2xl border-2 border-hf-yellow-400 flex items-center gap-3">
                    <input type="checkbox" id="is_verified" name="is_verified" value="1"
                           {{ old('is_verified', $user->email_verified_at !== null) ? 'checked' : '' }}
                           class="w-5 h-5 rounded text-hf-purple-900 focus:ring-hf-yellow-400 border-2 border-hf-purple-900">
                    <label for="is_verified" class="text-xs font-sans text-hf-purple-900 font-black cursor-pointer">
                        Email sudah terverifikasi
                    </label>
                </div>

                <div class="pt-4 flex items-center gap-3">
                    <button type="submit"
                            class="px-6 py-3 bg-hf-yellow-400 hover:bg-hf-yellow-500 text-hf-purple-900 font-display text-sm uppercase rounded-2xl border-3 border-hf-purple-900 shadow-hard btn-press cursor-pointer">
                        <x-icon name="save" class="mr-1.5" /> Simpan Perubahan
                    </button>
                    <a href="{{ route('admin.users.index') }}" class="px-4 py-3 text-xs font-display text-slate-500 hover:text-slate-800">
                        Batal
                    </a>
                </div>
            </form>
        </div>

    </div>
</x-admin-layout>
