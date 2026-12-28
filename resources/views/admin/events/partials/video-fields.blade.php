@php
    $currentEvent = $event ?? null;
    $memoryLinksText = old('memory_video_urls');
    if (is_array($memoryLinksText)) {
        $memoryLinksText = implode("\n", $memoryLinksText);
    }
    $memoryLinksText ??= implode("\n", $currentEvent?->memory_video_urls ?? []);
@endphp

<!-- Video: Hero Background & Kenangan Konser -->
<div class="space-y-4 pt-4 border-t-2 border-slate-100">
    <h3 class="font-display text-base text-hf-purple-900 uppercase border-b-2 border-slate-100 pb-2 flex items-center gap-2">
        <x-icon name="video" /> Video Latar & Kenangan Konser
    </h3>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <!-- Hero background video -->
        <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200 space-y-3">
            <span class="block font-display text-xs uppercase tracking-wider text-hf-purple-900">
                Video Latar Halaman Utama (Opsional)
            </span>
            <p class="text-[11px] text-slate-500 leading-relaxed">
                Diputar otomatis tanpa suara di belakang logo, seperti web DWP. Pilih salah satu: unggah file WebM, atau tempel link YouTube.
            </p>

            @if ($currentEvent?->hero_video)
                <div class="p-2 bg-white rounded-xl border space-y-2">
                    <video src="{{ asset('storage/' . $currentEvent->hero_video) }}" class="w-full h-24 object-cover rounded-lg" muted playsinline preload="metadata"></video>
                    <button type="submit" form="delete-event-video" name="video_path" value="{{ $currentEvent->hero_video }}"
                            onclick="return confirm('Hapus video latar ini?');"
                            class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-bold rounded-lg border border-rose-300 cursor-pointer">
                        <x-icon name="trash-2" class="mr-1.5" /> Hapus video latar
                    </button>
                </div>
            @endif

            <div>
                <label for="hero_video" class="block text-xs font-sans text-slate-700 font-bold mb-1">Unggah file video (format WebM, maks 100 MB)</label>
                <input type="file" id="hero_video" name="hero_video" accept=".webm,video/webm"
                       class="w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border file:border-hf-purple-900 file:text-[11px] file:font-display file:bg-hf-yellow-400 file:text-hf-purple-900">
                <p class="text-[10px] text-slate-400 mt-1">Saran: klip 10–30 detik, 720p, tanpa suara agar halaman tetap ringan.</p>
                @error('hero_video') <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="hero_video_url" class="block text-xs font-sans text-slate-700 font-bold mb-1">Atau link YouTube / file .webm</label>
                <input type="url" id="hero_video_url" name="hero_video_url" value="{{ old('hero_video_url', $currentEvent?->hero_video_url) }}"
                       placeholder="https://www.youtube.com/watch?v=..."
                       class="w-full px-3.5 py-2 bg-white rounded-xl border border-purple-300 font-sans text-xs focus:ring-2 focus:ring-hf-yellow-400">
                @error('hero_video_url') <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        <!-- Memory videos -->
        <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200 space-y-3">
            <span class="block font-display text-xs uppercase tracking-wider text-hf-purple-900">
                Video Kenangan Konser (Opsional)
            </span>
            <p class="text-[11px] text-slate-500 leading-relaxed">
                Tampil di section <b>"Kenangan Harfest"</b> di halaman utama. <b>Unggah file WebM</b> agar yang tampil hanya videonya (tanpa bingkai Instagram).
            </p>

            @if (! empty($currentEvent?->memory_videos))
                <div class="space-y-2">
                    @foreach ($currentEvent->memory_videos as $memoryVideoPath)
                        <div class="p-2 bg-white rounded-xl border flex items-center gap-3">
                            <video src="{{ asset('storage/' . $memoryVideoPath) }}" class="w-20 h-12 object-cover rounded-lg bg-black" muted playsinline preload="metadata"></video>
                            <span class="flex-1 text-[11px] text-slate-500 font-mono truncate">{{ basename($memoryVideoPath) }}</span>
                            <button type="submit" form="delete-event-video" name="video_path" value="{{ $memoryVideoPath }}"
                                    onclick="return confirm('Hapus video kenangan ini?');"
                                    class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-bold rounded-lg border border-rose-300 cursor-pointer">
                                <x-icon name="trash-2" class="mr-1.5" /> Hapus
                            </button>
                        </div>
                    @endforeach
                </div>
            @endif

            <div>
                <label for="memory_video_files" class="block text-xs font-sans text-slate-700 font-bold mb-1">Unggah video (format WebM, maks 50 MB per file, bisa pilih beberapa)</label>
                <input type="file" id="memory_video_files" name="memory_video_files[]" accept=".webm,video/webm" multiple
                       class="w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border file:border-hf-purple-900 file:text-[11px] file:font-display file:bg-hf-yellow-400 file:text-hf-purple-900">
                @error('memory_video_files') <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p> @enderror
                @foreach ($errors->get('memory_video_files.*') as $fileErrors)
                    @foreach ($fileErrors as $fileError)
                        <p class="text-xs text-rose-600 font-bold mt-1">{{ $fileError }}</p>
                    @endforeach
                @endforeach
            </div>

            <label for="memory_video_urls" class="block text-xs font-sans text-slate-700 font-bold">
                Atau tempel link (YouTube, Instagram, .webm), satu per baris
            </label>
            <p class="text-[10px] text-slate-400">Catatan: link Instagram akan tampil dengan bingkai Instagram.</p>
            <textarea id="memory_video_urls" name="memory_video_urls" rows="6"
                      placeholder="https://www.instagram.com/reel/XXXXXXXX/&#10;https://www.youtube.com/watch?v=XXXXXXXX"
                      class="w-full px-3.5 py-2.5 bg-white rounded-xl border border-purple-300 font-mono text-xs focus:ring-2 focus:ring-hf-yellow-400">{{ $memoryLinksText }}</textarea>
            @error('memory_video_urls') <p class="text-xs text-rose-600 font-bold mt-1">{{ $message }}</p> @enderror
            @foreach ($errors->get('memory_video_urls.*') as $linkErrors)
                @foreach ($linkErrors as $linkError)
                    <p class="text-xs text-rose-600 font-bold mt-1">{{ $linkError }}</p>
                @endforeach
            @endforeach
        </div>
    </div>
</div>
