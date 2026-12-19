{{-- Petunjuk pasang aplikasi untuk pengguna iPhone/iPad (Safari tidak punya tombol "Install" otomatis). --}}
<div x-data="{
        show: false,
        init() {
            const isIos = /iphone|ipad|ipod/i.test(navigator.userAgent)
                || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
            const isStandalone = window.navigator.standalone === true
                || window.matchMedia('(display-mode: standalone)').matches;
            this.show = isIos && !isStandalone && localStorage.getItem('hf-ios-install-hint') !== 'dismissed';
        },
        dismiss() {
            this.show = false;
            localStorage.setItem('hf-ios-install-hint', 'dismissed');
        },
     }"
     x-show="show"
     style="display: none"
     x-transition
     class="fixed bottom-4 inset-x-4 z-50 mx-auto max-w-md bg-hf-purple-900 text-white border-4 border-hf-purple-950 rounded-2xl shadow-hard p-4 flex items-start gap-3">
    <img src="{{ asset('icons/icon-192.png') }}" alt="" class="w-12 h-12 rounded-xl shrink-0">
    <div class="text-sm leading-snug flex-1">
        <p class="font-extrabold text-hf-yellow-400">Pasang aplikasi Harfest</p>
        <p class="mt-1">Ketuk tombol <span class="font-bold">Bagikan</span>
            <svg class="inline w-4 h-4 -mt-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3v12M8 7l4-4 4 4M5 11v9h14v-9"/></svg>
            di Safari, lalu pilih <span class="font-bold">"Tambah ke Layar Utama"</span>.</p>
    </div>
    <button type="button" @click="dismiss()" class="text-white/70 hover:text-white text-xl leading-none font-bold" aria-label="Tutup">&times;</button>
</div>
