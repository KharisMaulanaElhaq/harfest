<x-admin-layout>
    <x-slot:title>Edit {{ $ticketType->name }} - Harfest Admin</x-slot:title>
    <x-slot:header>Edit Kategori Tiket</x-slot:header>

    <div class="max-w-3xl space-y-6">

        <div class="flex items-center justify-between">
            <a href="{{ route('admin.ticket-types.index') }}" 
               class="inline-flex items-center gap-2 font-display text-xs text-hf-purple-900 bg-white hover:bg-slate-50 px-4 py-2 rounded-xl border-2 border-hf-purple-900 shadow-hard-xs">
                <span><x-icon name="arrow-left" class="mr-1.5" /> Kembali ke Daftar Tiket</span>
            </a>
        </div>

        <div class="bg-white rounded-3xl border-3 border-hf-purple-900 shadow-hard p-6 sm:p-8">
            <form action="{{ route('admin.ticket-types.update', $ticketType->id) }}" method="POST" class="space-y-5">
                @csrf
                @method('PUT')

                <!-- Event Select -->
                <div>
                    <label for="event_id" class="block font-display text-xs uppercase tracking-wider text-hf-purple-900 mb-1">
                        Pilih Event Konser <span class="text-rose-500">*</span>
                    </label>
                    <select id="event_id" name="event_id" required
                            class="w-full px-3.5 py-2.5 rounded-xl border-2 border-hf-purple-900 font-sans text-sm focus:outline-none focus:ring-2 focus:ring-hf-yellow-400">
                        @foreach ($events as $ev)
                            <option value="{{ $ev->id }}" {{ old('event_id', $ticketType->event_id) == $ev->id ? 'selected' : '' }}>
                                {{ $ev->name }} ({{ $ev->venue }})
                            </option>
                        @endforeach
                    </select>
                    @error('event_id') <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="name" class="block font-display text-xs uppercase tracking-wider text-hf-purple-900 mb-1">
                        Nama Kategori Tiket <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="name" name="name" value="{{ old('name', $ticketType->name) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl border-2 border-hf-purple-900 font-sans text-sm focus:outline-none focus:ring-2 focus:ring-hf-yellow-400">
                    @error('name') <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="price" class="block font-display text-xs uppercase tracking-wider text-hf-purple-900 mb-1">
                            Harga Tiket (Rp) <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" id="price" name="price" value="{{ old('price', $ticketType->price) }}" min="0" step="1000" required
                               class="w-full px-3.5 py-2.5 rounded-xl border-2 border-hf-purple-900 font-sans text-sm focus:outline-none focus:ring-2 focus:ring-hf-yellow-400">
                        @error('price') <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="quota" class="block font-display text-xs uppercase tracking-wider text-hf-purple-900 mb-1">
                            Kuota Total <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" id="quota" name="quota" value="{{ old('quota', $ticketType->quota) }}" min="{{ $committedQuota }}" required
                               class="w-full px-3.5 py-2.5 rounded-xl border-2 border-hf-purple-900 font-sans text-sm focus:outline-none focus:ring-2 focus:ring-hf-yellow-400">
                        <span class="text-[10px] text-slate-500 block mt-1">
                            Minimal: <strong class="text-hf-pink-600">{{ $committedQuota }}</strong> (jumlah terjual & aktif)
                        </span>
                        @error('quota') <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="people_per_ticket" class="block font-display text-xs uppercase tracking-wider text-hf-purple-900 mb-1">
                            Orang Per Tiket <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" id="people_per_ticket" name="people_per_ticket" value="{{ old('people_per_ticket', $ticketType->people_per_ticket) }}" min="1" max="10" required
                               class="w-full px-3.5 py-2.5 rounded-xl border-2 border-hf-purple-900 font-sans text-sm focus:outline-none focus:ring-2 focus:ring-hf-yellow-400">
                        @error('people_per_ticket') <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="description" class="block font-display text-xs uppercase tracking-wider text-hf-purple-900 mb-1">
                        Deskripsi / Fasilitas Tiket <span class="text-rose-500">*</span>
                    </label>
                    <textarea id="description" name="description" rows="3" required
                              class="w-full px-3.5 py-2.5 rounded-xl border-2 border-hf-purple-900 font-sans text-sm focus:outline-none focus:ring-2 focus:ring-hf-yellow-400">{{ old('description', $ticketType->description) }}</textarea>
                    @error('description') <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Sales Schedule (Early Bird) -->
                <div class="p-4 bg-yellow-50 rounded-2xl border border-yellow-300 space-y-4">
                    <div>
                        <span class="font-display text-xs uppercase tracking-wider text-hf-purple-900 block">
                            Jadwal Jual Tiket Ini (Opsional, untuk Early Bird / Presale)
                        </span>
                        <span class="text-[10px] text-slate-500 block mt-1">
                            Kosongkan untuk mengikuti jadwal penjualan event. Tiket otomatis ditutup saat kuota habis atau tanggal selesai lewat.
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="sales_start_at" class="block text-xs font-sans text-slate-700 font-bold mb-1">Mulai Dijual:</label>
                            <input type="datetime-local" id="sales_start_at" name="sales_start_at" value="{{ old('sales_start_at', $ticketType->sales_start_at?->format('Y-m-d\TH:i')) }}"
                                   class="w-full px-3.5 py-2 bg-white rounded-xl border border-yellow-400 font-sans text-xs focus:ring-2 focus:ring-hf-yellow-400">
                            @error('sales_start_at') <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="sales_end_at" class="block text-xs font-sans text-slate-700 font-bold mb-1">Berhenti Dijual:</label>
                            <input type="datetime-local" id="sales_end_at" name="sales_end_at" value="{{ old('sales_end_at', $ticketType->sales_end_at?->format('Y-m-d\TH:i')) }}"
                                   class="w-full px-3.5 py-2 bg-white rounded-xl border border-yellow-400 font-sans text-xs focus:ring-2 focus:ring-hf-yellow-400">
                            @error('sales_end_at') <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="opens_after_ticket_type_id" class="block text-xs font-sans text-slate-700 font-bold mb-1">
                            Baru Dijual Setelah Tiket Ini Habis / Ditutup:
                        </label>
                        <select id="opens_after_ticket_type_id" name="opens_after_ticket_type_id"
                                class="w-full px-3.5 py-2 bg-white rounded-xl border border-yellow-400 font-sans text-xs focus:ring-2 focus:ring-hf-yellow-400">
                            <option value="">Tidak ada (langsung dijual)</option>
                            @foreach ($predecessorOptions as $option)
                                <option value="{{ $option->id }}" {{ old('opens_after_ticket_type_id', $ticketType->opens_after_ticket_type_id) == $option->id ? 'selected' : '' }}>
                                    {{ $option->name }} ({{ $option->event?->name }})
                                </option>
                            @endforeach
                        </select>
                        <span class="text-[10px] text-slate-500 block mt-1">
                            Contoh: atur tiket Reguler agar baru dijual setelah tiket Early Bird habis atau masa jualnya lewat.
                        </span>
                        @error('opens_after_ticket_type_id') <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <!-- Checkboxes -->
                <div class="space-y-3 p-4 bg-purple-50 rounded-2xl border border-purple-200">
                    <div class="flex items-center gap-3">
                        <input type="checkbox" id="requires_student_id" name="requires_student_id" value="1" {{ old('requires_student_id', $ticketType->requires_student_id) ? 'checked' : '' }}
                               class="w-5 h-5 rounded text-hf-purple-900 focus:ring-hf-yellow-400">
                        <label for="requires_student_id" class="text-xs font-sans text-purple-950 font-bold cursor-pointer">
                            Khusus Civitas Akademika (Wajib input NIM dan unggah foto KTM saat pesan)
                        </label>
                    </div>

                    <div class="flex items-center gap-3">
                        <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $ticketType->is_active) ? 'checked' : '' }}
                               class="w-5 h-5 rounded text-hf-purple-900 focus:ring-hf-yellow-400">
                        <label for="is_active" class="text-xs font-sans text-purple-950 font-bold cursor-pointer">
                            Aktifkan kategori ini agar bisa dipesan di Landing Page
                        </label>
                    </div>
                </div>

                <div class="pt-4 flex items-center gap-3">
                    <button type="submit" 
                            class="px-6 py-3 bg-hf-yellow-400 hover:bg-hf-yellow-500 text-hf-purple-900 font-display text-sm uppercase rounded-2xl border-3 border-hf-purple-900 shadow-hard btn-press cursor-pointer">
                        <x-icon name="save" class="mr-1.5" /> Simpan Perubahan Tiket
                    </button>
                    <a href="{{ route('admin.ticket-types.index') }}" class="px-4 py-3 text-xs font-display text-slate-500 hover:text-slate-800">
                        Batal
                    </a>
                </div>
            </form>
        </div>

    </div>
</x-admin-layout>
