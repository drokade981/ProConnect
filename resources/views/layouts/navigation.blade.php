<nav x-data="{ open: false }" class="bg-white border-b border-gray-100 hunar-app-nav print:hidden">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 text-xl font-bold text-indigo-600">
                        <img src="{{ asset('images/hunar-logo.jpg') }}" alt="Hunar logo" class="w-9 h-9 rounded-lg object-cover bg-white shadow-sm" />
                        <span>{{ config('app.name', 'HunarApp') }}</span>
                    </a>
                </div>

                <!-- Navigation Links (Desktop) -->
                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex items-center">
                    <a href="{{ route('dashboard') }}" class="inline-flex items-center px-1 pt-1 border-b-2 {{ request()->routeIs('dashboard') ? 'border-indigo-400 text-gray-900' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }} text-sm font-medium leading-5">
                        {{ __('Dashboard') }}
                    </a>

                    @if (! Auth::check() || Auth::user()->role !== 'provider')
                        <a href="{{ route('bookings.create') }}" class="inline-flex items-center px-1 pt-1 border-b-2 {{ request()->routeIs('bookings.create') ? 'border-indigo-400 text-gray-900' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }} text-sm font-medium leading-5">
                            Book Service
                        </a>

                        <a href="{{ route('bookings.my') }}" class="inline-flex items-center px-1 pt-1 border-b-2 {{ request()->routeIs('bookings.my') ? 'border-indigo-400 text-gray-900' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }} text-sm font-medium leading-5">
                            My Bookings
                        </a>

                        <a href="{{ route('bookings.track-page') }}" class="inline-flex items-center px-1 pt-1 border-b-2 {{ request()->routeIs('bookings.track-page') ? 'border-indigo-400 text-gray-900' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }} text-sm font-medium leading-5">
                            Help &amp; Disputes
                        </a>

                        <a href="{{ route('referrals.index') }}" class="inline-flex items-center px-1 pt-1 border-b-2 {{ request()->routeIs('referrals.*') ? 'border-indigo-400 text-gray-900' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }} text-sm font-medium leading-5">
                            Refer &amp; Earn
                        </a>
                    @endif

                    @auth
                        @if (Auth::user()->role === 'provider')
                            <a href="{{ route('provider.requests') }}" class="inline-flex items-center px-1 pt-1 border-b-2 {{ request()->routeIs('provider.*') ? 'border-indigo-400 text-gray-900' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }} text-sm font-medium leading-5">
                                Job Requests
                            </a>
                        @endif

                        <a href="{{ route('notifications.index') }}" class="inline-flex items-center px-1 pt-1 border-b-2 {{ request()->routeIs('notifications.*') ? 'border-indigo-400 text-gray-900' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }} text-sm font-medium leading-5">
                            Notifications
                        </a>
                    @endauth

                    @auth
                        @if (in_array(Auth::user()->role ?? '', ['admin', 'support']))
                            <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold uppercase tracking-wider bg-gradient-to-r from-violet-600 via-fuchsia-600 to-pink-600 text-white shadow-md shadow-fuchsia-600/30 hover:opacity-90 transition">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                Admin Console
                            </a>
                        @endif
                    @endauth
                </div>
            </div>

            <!-- Settings Dropdown / Theme / Notifications / Profile & Logout (Desktop) -->
            <div class="hidden sm:flex sm:items-center sm:ms-6 space-x-3">
                <button type="button" id="app-theme-toggle" class="hunar-theme-toggle" aria-label="Switch theme">
                    <svg id="app-icon-sun" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="display:none;" aria-hidden="true">
                        <circle cx="12" cy="12" r="5" /><line x1="12" y1="1" x2="12" y2="3" /><line x1="12" y1="21" x2="12" y2="23" /><line x1="4.22" y1="4.22" x2="5.64" y2="5.64" /><line x1="18.36" y1="18.36" x2="19.78" y2="19.78" /><line x1="1" y1="12" x2="3" y2="12" /><line x1="21" y1="12" x2="23" y2="12" /><line x1="4.22" y1="19.78" x2="5.64" y2="18.36" /><line x1="18.36" y1="5.64" x2="19.78" y2="4.22" />
                    </svg>
                    <svg id="app-icon-moon" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="display:none;" aria-hidden="true">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z" />
                    </svg>
                    <svg id="app-icon-system" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <rect x="2" y="3" width="20" height="14" rx="2" ry="2" /><line x1="8" y1="21" x2="16" y2="21" /><line x1="12" y1="17" x2="12" y2="21" />
                    </svg>
                    <span id="app-theme-label">System</span>
                </button>

                @auth
                    @php
                        $navNotifications = \App\Models\Notification::where('user_id', Auth::id())
                            ->latest()
                            ->take(6)
                            ->get();
                        $unreadCount = \App\Models\Notification::where('user_id', Auth::id())
                            ->whereNull('read_at')
                            ->count();
                    @endphp
                    <div class="relative" x-data="{ notifOpen: false }">
                        <button type="button" @click="notifOpen = ! notifOpen" class="relative p-2 rounded-full text-gray-500 hover:text-indigo-600 hover:bg-gray-100 transition" aria-label="Notifications">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                            @if ($unreadCount > 0)
                                <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-500 text-white text-[10px] font-bold flex items-center justify-center">
                                    {{ $unreadCount }}
                                </span>
                            @endif
                        </button>

                        <div x-show="notifOpen" @click.away="notifOpen = false" x-cloak class="absolute right-0 mt-2 w-80 bg-white rounded-xl shadow-xl border border-gray-200 z-50 overflow-hidden">
                            <div class="px-4 py-2.5 border-b border-gray-100 flex items-center justify-between">
                                <span class="text-xs font-bold uppercase tracking-wider text-gray-600">Notifications</span>
                                @if ($unreadCount > 0)
                                    <form method="POST" action="{{ route('notifications.read-all') }}">
                                        @csrf
                                        <button type="submit" class="text-[11px] font-semibold text-indigo-600 hover:underline">Mark all read</button>
                                    </form>
                                @endif
                            </div>
                            <div class="max-h-72 overflow-y-auto divide-y divide-gray-100">
                                @forelse ($navNotifications as $note)
                                    <a href="{{ route('notifications.open', $note->id) }}" class="block px-4 py-3 hover:bg-indigo-50/60 transition {{ $note->read_at ? 'opacity-70' : 'bg-indigo-50/30' }}">
                                        <div class="text-xs font-bold text-gray-900 flex items-center justify-between gap-2">
                                            <span>{{ $note->title }}</span>
                                            @if (! $note->read_at)
                                                <span class="w-2 h-2 rounded-full bg-indigo-600 shrink-0"></span>
                                            @endif
                                        </div>
                                        <p class="text-[11px] text-gray-600 mt-0.5">{{ $note->body }}</p>
                                    </a>
                                @empty
                                    <div class="px-4 py-6 text-center text-xs text-gray-500">No notifications yet.</div>
                                @endforelse
                            </div>
                            <a href="{{ route('notifications.index') }}" class="block px-4 py-2.5 text-center text-xs font-bold text-indigo-600 border-t border-gray-100 hover:bg-indigo-50/50 transition">
                                View all notifications &rarr;
                            </a>
                        </div>
                    </div>

                    <a href="{{ route('profile.edit') }}" class="text-sm font-medium text-gray-700 hover:text-indigo-600">
                        {{ Auth::user()->name }}
                    </a>
                    <form method="POST" action="{{ route('logout') }}" class="inline ms-2">
                        @csrf
                        <button type="submit" class="text-sm text-gray-500 hover:text-red-600">
                            {{ __('Log Out') }}
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="text-sm font-medium text-gray-700 hover:text-indigo-600">
                        {{ __('Log in') }}
                    </a>
                    <a href="{{ route('register') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">
                        {{ __('Register') }}
                    </a>
                @endauth
            </div>

            <!-- Hamburger Button (Mobile) -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu (Mobile) -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden border-t border-gray-200 py-3 px-4 space-y-3">
        <a href="{{ route('dashboard') }}" class="block text-base font-medium {{ request()->routeIs('dashboard') ? 'text-indigo-600 font-semibold' : 'text-gray-600 hover:text-gray-900' }}">
            {{ __('Dashboard') }}
        </a>
        @if (! Auth::check() || Auth::user()->role !== 'provider')
            <a href="{{ route('bookings.create') }}" class="block text-base font-medium {{ request()->routeIs('bookings.create') ? 'text-indigo-600 font-semibold' : 'text-gray-600 hover:text-gray-900' }}">
                Book Service
            </a>
            <a href="{{ route('bookings.my') }}" class="block text-base font-medium {{ request()->routeIs('bookings.my') ? 'text-indigo-600 font-semibold' : 'text-gray-600 hover:text-gray-900' }}">
                My Bookings
            </a>
            <a href="{{ route('bookings.track-page') }}" class="block text-base font-medium {{ request()->routeIs('bookings.track-page') ? 'text-indigo-600 font-semibold' : 'text-gray-600 hover:text-gray-900' }}">
                Help &amp; Disputes
            </a>
            <a href="{{ route('referrals.index') }}" class="block text-base font-medium {{ request()->routeIs('referrals.*') ? 'text-indigo-600 font-semibold' : 'text-gray-600 hover:text-gray-900' }}">
                Refer &amp; Earn
            </a>
        @endif
        @auth
            @if (Auth::user()->role === 'provider')
                <a href="{{ route('provider.requests') }}" class="block text-base font-medium {{ request()->routeIs('provider.*') ? 'text-indigo-600 font-semibold' : 'text-gray-600 hover:text-gray-900' }}">
                    Job Requests
                </a>
            @endif
            <a href="{{ route('notifications.index') }}" class="block text-base font-medium {{ request()->routeIs('notifications.*') ? 'text-indigo-600 font-semibold' : 'text-gray-600 hover:text-gray-900' }}">
                Notifications
            </a>
        @endauth
        <button type="button" id="app-theme-toggle-mobile" class="hunar-theme-toggle" aria-label="Switch theme">
            <span>Theme:</span>
            <span id="app-theme-label-mobile">System</span>
        </button>

        @auth
            @if (in_array(Auth::user()->role ?? '', ['admin', 'support']))
                <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold uppercase tracking-wider bg-gradient-to-r from-violet-600 via-fuchsia-600 to-pink-600 text-white shadow-md shadow-fuchsia-600/30">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    Admin Console
                </a>
            @endif

            <div class="pt-3 border-t border-gray-100">
                <div class="text-sm font-semibold text-gray-800">{{ Auth::user()->name }}</div>
                <div class="text-xs text-gray-500">{{ Auth::user()->email }}</div>
                <div class="mt-2 flex gap-4">
                    <a href="{{ route('profile.edit') }}" class="text-xs text-indigo-600 hover:underline">Profile</a>
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="text-xs text-red-600 hover:underline">Log Out</button>
                    </form>
                </div>
            </div>
        @else
            <div class="pt-2 border-t border-gray-100 flex gap-4">
                <a href="{{ route('login') }}" class="text-sm text-gray-600 hover:text-gray-900">Log in</a>
                <a href="{{ route('register') }}" class="text-sm text-indigo-600 font-semibold">Register</a>
            </div>
        @endauth
    </div>
</nav>

<script>
    (function () {
        const KEY = 'hunar_theme';
        const MODES = ['system', 'light', 'dark'];
        const LABELS = { system: 'System', light: 'Light', dark: 'Dark' };

        const btnDesktop = document.getElementById('app-theme-toggle');
        const btnMobile = document.getElementById('app-theme-toggle-mobile');
        const labelDesktop = document.getElementById('app-theme-label');
        const labelMobile = document.getElementById('app-theme-label-mobile');
        const iconSun = document.getElementById('app-icon-sun');
        const iconMoon = document.getElementById('app-icon-moon');
        const iconSys = document.getElementById('app-icon-system');

        function getSaved() {
            try {
                const v = localStorage.getItem(KEY);
                return MODES.includes(v) ? v : 'system';
            } catch (e) {
                return 'system';
            }
        }

        function apply(mode) {
            const root = document.documentElement;
            if (mode === 'light' || mode === 'dark') {
                root.setAttribute('data-theme', mode);
            } else {
                root.removeAttribute('data-theme');
            }
            try { localStorage.setItem(KEY, mode); } catch (e) {}

            if (labelDesktop) labelDesktop.textContent = LABELS[mode];
            if (labelMobile) labelMobile.textContent = LABELS[mode];
            if (iconSun) iconSun.style.display = mode === 'light' ? 'block' : 'none';
            if (iconMoon) iconMoon.style.display = mode === 'dark' ? 'block' : 'none';
            if (iconSys) iconSys.style.display = mode === 'system' ? 'block' : 'none';
        }

        let current = getSaved();
        apply(current);

        [btnDesktop, btnMobile].forEach((btn) => {
            if (!btn) return;
            btn.addEventListener('click', () => {
                current = MODES[(MODES.indexOf(current) + 1) % MODES.length];
                apply(current);
            });
        });
    })();
</script>
