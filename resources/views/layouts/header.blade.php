<!-- Header -->
<nav class="fixed top-0 right-0 left-0 z-50 h-16 px-4 flex items-center justify-between bg-white dark:bg-gray-900 border-b border-gray-200 dark:border-gray-800">
    <div class="flex items-center gap-2">
        <button type="button" class="p-2 text-gray-500 rounded-lg hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-800" onclick="toggleSidebar()" aria-label="Menu">
            <i class="fas fa-bars text-lg"></i>
        </button>
        <a href="{{ auth()->user()->role === 'cashier' ? route('daily-sheets.index') : route('dashboard') }}" class="flex items-center gap-2">
            <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-brand-600 to-brand-900 flex items-center justify-center shadow">
                <i class="fas fa-champagne-glasses text-gold-400"></i>
            </span>
            <span class="leading-tight">
                <span class="block text-lg font-extrabold tracking-tight text-gray-900 dark:text-white">{{ App\Models\Setting::shop() }}</span>
                <span class="block text-[11px] text-gray-500 dark:text-gray-400 -mt-0.5">Wines &amp; Spirits</span>
            </span>
        </a>
    </div>

    <div class="flex items-center gap-2">
        <span class="hidden sm:inline-flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400 mr-2">
            <i class="far fa-calendar"></i>{{ now()->format('D, d M Y') }}
        </span>
        <button type="button" onclick="toggleDarkMode()" class="p-2 text-gray-500 rounded-lg hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-800" aria-label="Dark mode">
            <span class="dark:hidden"><i class="fas fa-moon"></i></span><span class="hidden dark:inline"><i class="fas fa-sun"></i></span>
        </button>
        <div class="relative">
            <button type="button" onclick="toggleUserMenu()" id="user-menu-button" class="flex items-center gap-2 rounded-full pl-1 pr-3 py-1 bg-gray-100 dark:bg-gray-800">
                <span class="w-8 h-8 rounded-full bg-brand-700 text-white font-semibold flex items-center justify-center">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                <span class="hidden md:block text-sm font-medium text-gray-800 dark:text-gray-100">{{ auth()->user()->name }}</span>
                <i class="fas fa-chevron-down text-xs text-gray-500"></i>
            </button>
            <div id="user-menu" class="hidden absolute right-0 mt-2 w-56 bg-white dark:bg-gray-800 rounded-xl shadow-lg ring-1 ring-black/5 py-1 z-50">
                <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-700">
                    <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ auth()->user()->name }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ auth()->user()->email }}</p>
                </div>
                <a href="{{ route('users.profile') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-700">
                    <i class="fas fa-user mr-2 w-4"></i>My profile &amp; password
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-gray-50 dark:text-red-400 dark:hover:bg-gray-700">
                        <i class="fas fa-right-from-bracket mr-2 w-4"></i>Sign out
                    </button>
                </form>
            </div>
        </div>
    </div>
</nav>

<script>
    function toggleUserMenu() {
        document.getElementById('user-menu').classList.toggle('hidden');
    }
    document.addEventListener('click', function (event) {
        const menu = document.getElementById('user-menu');
        const btn = document.getElementById('user-menu-button');
        if (menu && btn && !menu.contains(event.target) && !btn.contains(event.target)) {
            menu.classList.add('hidden');
        }
    });
</script>
