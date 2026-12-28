<x-admin-layout>
    <x-slot:title>Pengaturan Rekening & QRIS - Harfest Admin</x-slot:title>
    <x-slot:header>Pengaturan Pembayaran</x-slot:header>

    <div class="max-w-4xl space-y-6">

        <!-- Event Context Banner -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border-3 border-hf-purple-900 shadow-hard-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-lg text-[11px] font-display uppercase bg-purple-100 text-hf-purple-900 border border-purple-200 mb-1">
                    <x-icon name="calendar-days" class="mr-1.5" /> Event Kerja Aktif: {{ $event->name }}
                </span>
                <h2 class="font-display text-xl text-hf-purple-900 uppercase">
                    Rekening Transfer & QRIS Panitia
                </h2>
                <p class="text-xs text-slate-500 font-sans mt-0.5">
                    Informasi ini akan ditampilkan ke pembeli di halaman pembayaran pesanan untuk event ini.
                </p>
            </div>

            <a href="{{ route('admin.payments.index') }}"
               class="inline-flex items-center gap-2 font-display text-xs text-hf-purple-900 bg-slate-50 hover:bg-slate-100 px-4 py-2.5 rounded-xl border-2 border-hf-purple-900 shadow-hard-xs shrink-0">
                <span><x-icon name="arrow-left" class="mr-1.5" /> Verifikasi Bayar</span>
            </a>
        </div>

        <!-- Form Card -->
        <div class="bg-white rounded-3xl border-3 border-hf-purple-900 shadow-hard p-6 sm:p-8">
            <form action="{{ route('admin.payment-settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                @csrf
                @method('PUT')

                <!-- Bank Transfer Settings -->
                <div class="space-y-4">
                    <h3 class="font-display text-base text-hf-purple-900 uppercase border-b-2 border-slate-100 pb-2 flex items-center gap-2">
                        <x-icon name="landmark" /> Rekening Transfer Bank
                    </h3>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label for="bank_name" class="block font-display text-xs uppercase tracking-wider text-hf-purple-900 mb-1">
                                Nama Bank <span class="text-rose-500">*</span>
                            </label>
                            <input type="text"
                                   id="bank_name"
                                   name="bank_name"
                                   value="{{ old('bank_name', $event->paymentBankName()) }}"
                                   placeholder="Contoh: BCA / Mandiri / BRI"
                                   required
                                   class="w-full px-3.5 py-2.5 rounded-xl border-2 border-hf-purple-900 font-sans text-sm focus:outline-none focus:ring-2 focus:ring-hf-yellow-400">
                            @error('bank_name') <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="bank_account_number" class="block font-display text-xs uppercase tracking-wider text-hf-purple-900 mb-1">
                                Nomor Rekening <span class="text-rose-500">*</span>
                            </label>
                            <input type="text"
                                   id="bank_account_number"
                                   name="bank_account_number"
                                   value="{{ old('bank_account_number', $event->paymentAccountNumber()) }}"
                                   placeholder="Contoh: 1234567890"
                                   required
                                   class="w-full px-3.5 py-2.5 rounded-xl border-2 border-hf-purple-900 font-mono text-sm focus:outline-none focus:ring-2 focus:ring-hf-yellow-400">
                            @error('bank_account_number') <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="bank_account_holder" class="block font-display text-xs uppercase tracking-wider text-hf-purple-900 mb-1">
                                Atas Nama <span class="text-rose-500">*</span>
                            </label>
                            <input type="text"
                                   id="bank_account_holder"
                                   name="bank_account_holder"
                                   value="{{ old('bank_account_holder', $event->paymentAccountHolder()) }}"
                                   placeholder="Contoh: Panitia Harfest"
                                   required
                                   class="w-full px-3.5 py-2.5 rounded-xl border-2 border-hf-purple-900 font-sans text-sm focus:outline-none focus:ring-2 focus:ring-hf-yellow-400">
                            @error('bank_account_holder') <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <!-- QRIS Settings -->
                <div class="space-y-4 pt-4 border-t-2 border-slate-100"
                     x-data="{
                         previewUrl: @js($event->qrisImageUrl()),
                         fileName: '',
                         handleFile(e) {
                             const file = e.target.files[0];
                             if (!file) return;
                             this.fileName = file.name;
                             const reader = new FileReader();
                             reader.onload = (ev) => { this.previewUrl = ev.target.result; };
                             reader.readAsDataURL(file);
                         }
                     }">
                    <h3 class="font-display text-base text-hf-purple-900 uppercase border-b-2 border-slate-100 pb-2 flex items-center gap-2">
                        <x-icon name="qr-code" /> QRIS Panitia Harfest
                    </h3>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-start">
                        <!-- Current / Preview QRIS -->
                        <div class="flex flex-col items-center p-4 bg-slate-50 rounded-2xl border-2 border-dashed border-hf-purple-900">
                            <span class="font-display text-[11px] uppercase tracking-wider text-slate-500 mb-2">
                                Pratinjau QRIS
                            </span>

                            <template x-if="previewUrl">
                                <img :src="previewUrl"
                                     alt="Preview QRIS Panitia"
                                     class="w-44 h-44 object-contain bg-white rounded-xl border-2 border-hf-purple-900 p-1.5 shadow-hard-xs">
                            </template>

                            <template x-if="!previewUrl">
                                <div class="w-44 h-44 bg-white rounded-xl border-2 border-slate-200 flex flex-col items-center justify-center text-center p-3">
                                    <svg class="w-16 h-16 text-hf-purple-900 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                                    </svg>
                                    <span class="text-[11px] text-slate-400 font-sans mt-2">Belum ada gambar QRIS diunggah</span>
                                </div>
                            </template>
                        </div>

                        <!-- Upload Input & Controls -->
                        <div class="md:col-span-2 space-y-4">
                            <div>
                                <label for="qris_image" class="block font-display text-xs uppercase tracking-wider text-hf-purple-900 mb-1">
                                    Unggah Gambar QRIS Baru
                                </label>
                                <input type="file"
                                       id="qris_image"
                                       name="qris_image"
                                       accept="image/png,image/jpeg,image/webp"
                                       @change="handleFile($event)"
                                       class="block w-full text-xs text-slate-600 font-sans file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-2 file:border-hf-purple-900 file:font-display file:text-xs file:uppercase file:bg-hf-yellow-400 file:text-hf-purple-900 hover:file:bg-hf-yellow-500 cursor-pointer">
                                <p class="text-[11px] text-slate-500 font-sans mt-1.5">
                                    Format: JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB. Disarankan rasio 1:1 (persegi) agar mudah di-scan.
                                </p>
                                @error('qris_image') <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p> @enderror
                            </div>

                            @if ($event->qris_image)
                                <label class="inline-flex items-center gap-2.5 p-3 rounded-xl bg-rose-50 border border-rose-200 cursor-pointer">
                                    <input type="checkbox"
                                           name="remove_qris"
                                           value="1"
                                           class="w-4 h-4 rounded border-rose-400 text-rose-600 focus:ring-rose-500">
                                    <span class="text-xs font-sans font-semibold text-rose-700">
                                        Hapus gambar QRIS saat ini (kembali ke placeholder / default)
                                    </span>
                                </label>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Submit -->
                <div class="pt-4 border-t-2 border-slate-100 flex items-center justify-end gap-3">
                    <button type="submit"
                            class="px-6 py-3 bg-hf-yellow-400 hover:bg-hf-yellow-500 text-hf-purple-900 font-display text-sm uppercase tracking-wider rounded-xl border-2 border-hf-purple-900 shadow-hard-sm btn-press transition-all">
                        <x-icon name="save" class="mr-1.5" /> Simpan Pengaturan Pembayaran
                    </button>
                </div>
            </form>
        </div>

    </div>
</x-admin-layout>
