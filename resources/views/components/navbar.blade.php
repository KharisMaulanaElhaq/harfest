<nav x-data="{
        mobileMenuOpen: false,
        userDropdownOpen: false,
        activeSection: 'beranda',
        initScrollSpy() {
            // Hanya aktifkan di halaman '/' (landing page)
            if (window.location.pathname !== '/') return;

            const sections = [
                { id: 'tiket',   key: 'tiket'   },
                { id: 'lineup',  key: 'lineup'  },
            ];

            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        this.activeSection = sections.find(s => s.id === entry.target.id)?.key ?? 'beranda';
                    }
                });
            }, {
                rootMargin: '-30% 0px -60% 0px',
                threshold: 0
            });

            sections.forEach(s => {
                const el = document.getElementById(s.id);
                if (el) observer.observe(el);
            });

            // Reset ke 'beranda' saat scroll balik ke paling atas
            window.addEventListener('scroll', () => {
                if (window.scrollY < 80) this.activeSection = 'beranda';
            }, { passive: true });
        }
    }"
    x-init="initScrollSpy()"
    class="sticky top-0 z-50 bg-hf-purple-900/95 backdrop-blur-md border-b-4 border-hf-purple-900 shadow-hard">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16 sm:h-20">
            <!-- Left: Logo (Official Harfest Logo: Globe + Harfest Plate + Player) -->
            <div class="flex items-center space-x-3">
                <a href="{{ url('/') }}" class="flex items-center group transform hover:scale-105 transition-transform duration-200">
                    <img src="{{ asset('images/brand/harfest-logo.png') }}" alt="Harfest {{ harfest_year() }} Logo" class="h-11 sm:h-16 w-auto object-contain select-none">
                </a>
            </div>

            <!-- Center: Desktop Navigation (Montserrat 700/800 Extrabold) -->
            <div class="hidden md:flex items-center space-x-6 font-sans font-extrabold text-base tracking-wider uppercase">
                {{-- BERANDA: aktif via PHP di halaman lain, aktif via Alpine scrollspy di landing --}}
                <a href="{{ url('/') }}"
                   class="transition-colors hover:text-hf-yellow-400
                          @if(!request()->is('/')) text-white @endif"
                   :class="window.location.pathname === '/'
                       ? (activeSection === 'beranda'
                           ? 'underline decoration-hf-pink-500 decoration-4 underline-offset-8'
                           : 'decoration-hf-pink-500')
                       : '{{ request()->is('/') ? '' : '' }}'">
                    Beranda
                </a>

                {{-- EVENT: murni PHP (halaman berbeda) --}}
                <a href="{{ route('events.index') }}"
                   class="transition-colors hover:text-hf-yellow-400 {{ request()->routeIs('events.*') ? 'underline decoration-hf-pink-500 decoration-4 underline-offset-8' : 'text-white' }}">
                    Event
                </a>

                {{-- LINEUP: scrollspy Alpine --}}
                <a href="{{ url('/#lineup') }}"
                   class="transition-colors hover:text-hf-yellow-400"
                   :class="activeSection === 'lineup'
                       ? 'underline decoration-hf-pink-500 decoration-4 underline-offset-8'
                       : 'decoration-hf-pink-500'">
                    Lineup
                </a>

                {{-- TIKET: scrollspy Alpine --}}
                <a href="{{ url('/#tiket') }}"
                   class="transition-colors hover:text-hf-yellow-400"
                   :class="activeSection === 'tiket'
                       ? 'underline decoration-hf-pink-500 decoration-4 underline-offset-8'
                       : 'decoration-hf-pink-500'">
                    Tiket
                </a>

                @auth
                    <a href="{{ Route::has('orders.index') ? route('orders.index') : url('/orders') }}" class="text-white hover:text-hf-yellow-400 transition-colors {{ request()->is('orders*') ? 'underline decoration-hf-pink-500 decoration-4 underline-offset-8' : '' }}">
                        Pesanan Saya
                    </a>
                    @if (Auth::user()->isAdmin() || Auth::user()->isStaff())
                        <a href="{{ Route::has('admin.dashboard') ? route('admin.dashboard') : url('/admin') }}" class="px-3.5 py-1.5 bg-hf-pink-500 text-white rounded-xl border-2 border-hf-purple-900 shadow-hard-sm hover:bg-hf-pink-400 text-xs font-black tracking-widest uppercase">
                            <x-icon name="layout-dashboard" class="mr-1.5" /> {{ Auth::user()->isStaff() ? 'Panel Petugas' : 'Panel Admin' }}
                        </a>
                    @endif
                @endauth
            </div>

            <!-- Right: Auth Buttons / User Menu (Montserrat 700/800) -->
            <div class="hidden md:flex items-center space-x-4">
                @auth
                    <!-- User Dropdown Menu -->
                    <div class="relative">
                        <button @click="userDropdownOpen = !userDropdownOpen" 
                                @click.away="userDropdownOpen = false"
                                class="inline-flex items-center gap-2 px-4 py-2 bg-hf-magenta text-hf-yellow-400 font-sans font-extrabold text-sm uppercase tracking-wider border-3 border-hf-purple-900 rounded-2xl shadow-hard-sm hover:bg-hf-pink-500 transition-colors">
                            <span><x-icon name="user" class="mr-1.5" /> {{ Auth::user()->name }}</span>
                            <svg class="w-4 h-4 fill-current transition-transform" :class="{'rotate-180': userDropdownOpen}" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/>
                            </svg>
                        </button>

                        <div x-show="userDropdownOpen" 
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 transform scale-95 -translate-y-2"
                             x-transition:enter-end="opacity-100 transform scale-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 transform scale-100"
                             x-transition:leave-end="opacity-0 transform scale-95"
                             class="absolute right-0 mt-2 w-56 bg-hf-purple-900 border-3 border-hf-purple-900 rounded-2xl shadow-hard-lg py-2 z-50 overflow-hidden font-sans"
                             style="display: none;">
                            
                            <div class="px-4 py-2 border-b-2 border-hf-purple-700">
                                <p class="text-xs text-purple-200 font-semibold">Login sebagai:</p>
                                <p class="text-sm font-black text-hf-yellow-400 truncate">{{ Auth::user()->email }}</p>
                            </div>

                            <a href="{{ Route::has('orders.index') ? route('orders.index') : url('/orders') }}" class="block px-4 py-2.5 text-sm font-bold text-white hover:bg-hf-magenta hover:text-hf-yellow-400">
                                <x-icon name="ticket" class="mr-1.5" /> Pesanan & E-Tiket
                            </a>

                            @if (Auth::user()->isAdmin() || Auth::user()->isStaff())
                                <a href="{{ Route::has('admin.dashboard') ? route('admin.dashboard') : url('/admin') }}" class="block px-4 py-2.5 text-sm font-bold text-hf-pink-400 hover:bg-hf-magenta">
                                    <x-icon name="settings" class="mr-1.5" /> {{ Auth::user()->isStaff() ? 'Panel Staff' : 'Dashboard Admin' }}
                                </a>
                            @endif

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2.5 text-sm font-bold text-rose-300 hover:bg-rose-950/60 hover:text-rose-200">
                                    <x-icon name="log-out" class="mr-1.5" /> Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="font-sans font-extrabold uppercase text-sm tracking-wider text-hf-yellow-400 hover:text-white px-3 py-2 transition-colors">
                        Masuk
                    </a>
                    <a href="{{ url('/#tiket') }}" class="inline-flex items-center gap-1.5 font-sans font-extrabold text-sm uppercase px-5 py-2.5 bg-hf-yellow-400 text-hf-purple-900 border-3 border-hf-purple-900 rounded-2xl shadow-hard-sm btn-press hover:bg-hf-yellow-500">
                        <span>Beli Tiket</span>
                        <x-icon name="ticket" />
                    </a>
                @endauth
            </div>

            <!-- Mobile Hamburger Button -->
            <div class="flex items-center md:hidden">
                <button @click="mobileMenuOpen = !mobileMenuOpen" 
                        class="p-2.5 rounded-2xl bg-hf-magenta text-hf-yellow-400 border-3 border-hf-purple-900 shadow-hard-sm focus:outline-none"
                        aria-label="Buka Menu Navigasi">
                    <svg class="h-6 w-6 stroke-current" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': mobileMenuOpen, 'inline-flex': !mobileMenuOpen }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': !mobileMenuOpen, 'inline-flex': mobileMenuOpen }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Mobile Drawer Menu -->
    <div x-show="mobileMenuOpen" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-4"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-4"
         class="md:hidden bg-hf-purple-900 border-t-3 border-hf-purple-700 px-4 pt-3 pb-6 space-y-3 font-sans font-extrabold uppercase"
         style="display: none;">
        
        <a href="{{ url('/') }}" @click="mobileMenuOpen = false" class="block px-3 py-2 rounded-xl text-base text-white hover:bg-hf-magenta hover:text-hf-yellow-400">
            <x-icon name="house" class="mr-1.5" /> Beranda
        </a>
        <a href="{{ route('events.index') }}" @click="mobileMenuOpen = false" class="block px-3 py-2 rounded-xl text-base text-white hover:bg-hf-magenta hover:text-hf-yellow-400">
            <x-icon name="calendar-days" class="mr-1.5" /> Daftar Event & Arsip
        </a>
        <a href="{{ url('/#lineup') }}" @click="mobileMenuOpen = false" class="block px-3 py-2 rounded-xl text-base text-white hover:bg-hf-magenta hover:text-hf-yellow-400">
            <x-icon name="music" class="mr-1.5" /> Lineup Band
        </a>
        <a href="{{ url('/#tiket') }}" @click="mobileMenuOpen = false" class="block px-3 py-2 rounded-xl text-base text-white hover:bg-hf-magenta hover:text-hf-yellow-400">
            <x-icon name="ticket" class="mr-1.5" /> Harga & Beli Tiket
        </a>

        @auth
            <a href="{{ Route::has('orders.index') ? route('orders.index') : url('/orders') }}" @click="mobileMenuOpen = false" class="block px-3 py-2 rounded-xl text-base text-white hover:bg-hf-magenta hover:text-hf-yellow-400">
                <x-icon name="shopping-bag" class="mr-1.5" /> Pesanan Saya
            </a>
            @if (Auth::user()->isAdmin() || Auth::user()->isStaff())
                <a href="{{ Route::has('admin.dashboard') ? route('admin.dashboard') : url('/admin') }}" @click="mobileMenuOpen = false" class="block px-3 py-2 rounded-xl text-base text-hf-pink-400 hover:bg-hf-magenta">
                    <x-icon name="layout-dashboard" class="mr-1.5" /> {{ Auth::user()->isStaff() ? 'Panel Petugas' : 'Panel Admin' }}
                </a>
            @endif
            <div class="pt-3 border-t-2 border-hf-purple-700 normal-case font-normal">
                <p class="text-xs text-purple-200 px-3">Halo, <strong>{{ Auth::user()->name }}</strong></p>
                <form method="POST" action="{{ route('logout') }}" class="mt-2">
                    @csrf
                    <button type="submit" class="w-full text-left px-3 py-2 rounded-xl text-base font-bold text-rose-300 hover:bg-rose-950/50">
                        <x-icon name="log-out" class="mr-1.5" /> Keluar (Logout)
                    </button>
                </form>
            </div>
        @else
            <div class="pt-3 border-t-2 border-hf-purple-700 flex flex-col gap-2">
                <a href="{{ route('login') }}" class="w-full text-center py-2.5 rounded-2xl bg-hf-magenta text-hf-yellow-400 border-2 border-hf-purple-900 shadow-hard-sm text-sm font-black">
                    Masuk Akun
                </a>
                <a href="{{ route('register') }}" class="w-full text-center py-2.5 rounded-2xl bg-hf-yellow-400 text-hf-purple-900 border-2 border-hf-purple-900 shadow-hard-sm text-sm font-black">
                    Daftar Akun Baru
                </a>
            </div>
        @endauth
    </div>
</nav>
