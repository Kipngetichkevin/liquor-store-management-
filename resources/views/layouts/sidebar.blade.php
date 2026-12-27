@php
    $role = auth()->user()->role;
    $isBoss = in_array($role, ['admin', 'manager']);
    $isStock = in_array($role, ['admin', 'manager', 'stock_keeper']);
    $isCashier = $role === 'cashier';

    // [label, route, icon, active-pattern]
    $sections = [];
    $sections[] = ['Daily work', array_values(array_filter([
        $isBoss ? ['Dashboard', 'dashboard', 'fa-gauge-high', 'dashboard'] : null,
        in_array($role, ['admin', 'manager', 'cashier']) ? ['Till', 'pos.index', 'fa-cash-register', 'pos.*'] : null,
        in_array($role, ['admin', 'manager', 'cashier']) ? [$isCashier ? "Today's Sheet" : 'Daily Stock Sheet', 'daily-sheets.index', 'fa-clipboard-list', 'daily-sheets.*'] : null,
        in_array($role, ['admin', 'manager', 'cashier']) ? ['Customer Debts', 'credit.index', 'fa-hand-holding-dollar', 'credit.*'] : null,
        in_array($role, ['admin', 'manager', 'cashier']) ? ['Customers', 'customers.index', 'fa-users', 'customers.*'] : null,
    ]))];
    if ($isStock) {
        $sections[] = ['Stock', [
            ['Products', 'products.index', 'fa-wine-bottle', 'products.*'],
            ['Categories', 'categories.index', 'fa-tags', 'categories.*'],
            ['Inventory', 'inventory.index', 'fa-boxes-stacked', 'inventory.*'],
            ['Suppliers', 'suppliers.index', 'fa-truck', 'suppliers.*'],
            ['Purchase Orders', 'purchase-orders.index', 'fa-file-invoice', 'purchase-orders.*'],
        ]];
    }
    if ($isBoss) {
        $sections[] = ['Reports', [
            ['Till sales', 'sales.index', 'fa-receipt', 'sales.index'],
            ['Weekly sales', 'sales.weekly', 'fa-chart-line', 'sales.weekly'],
            ['Monthly sales', 'sales.monthly', 'fa-calendar-days', 'sales.monthly'],
            ['Product sales', 'reports.products', 'fa-ranking-star', 'reports.products'],
            ['Till profit', 'reports.profit', 'fa-coins', 'reports.profit'],
        ]];
        $sections[] = ['Admin', array_values(array_filter([
            ['Users', 'users.index', 'fa-user-gear', 'users.index'],
            ['Activity log', 'users.activity.all', 'fa-clock-rotate-left', 'users.activity.all'],
            $role === 'admin' ? ['Settings', 'settings.edit', 'fa-gear', 'settings.*'] : null,
        ]))];
    }
@endphp
<aside id="sidebar" class="fixed top-0 left-0 z-40 w-64 h-screen pt-16 transition-all duration-300 -translate-x-full md:translate-x-0 bg-gradient-to-b from-brand-950 via-brand-900 to-brand-950 text-brand-100 shadow-xl">
    <div class="h-full px-3 pb-4 overflow-y-auto flex flex-col">
        <div class="mx-1 mt-4 mb-5 rounded-xl bg-white/5 ring-1 ring-white/10 p-3 flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-gradient-to-br from-gold-400 to-gold-600 text-brand-950 font-bold flex items-center justify-center">
                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
            </div>
            <div class="min-w-0">
                <p class="text-sm font-semibold text-white truncate">{{ auth()->user()->name }}</p>
                <p class="text-xs text-brand-300 capitalize">{{ $isCashier ? 'Attendant' : str_replace('_', ' ', $role) }}</p>
            </div>
        </div>

        <nav class="flex-1 space-y-5">
            @foreach($sections as [$title, $links])
                @if(count($links))
                    <div>
                        <p class="px-3 mb-1 text-[11px] font-semibold uppercase tracking-wider text-brand-400">{{ $title }}</p>
                        <ul class="space-y-0.5">
                            @foreach($links as [$label, $route, $icon, $pattern])
                                <li>
                                    <a href="{{ route($route) }}"
                                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition {{ request()->routeIs($pattern) ? 'bg-gradient-to-r from-gold-500 to-gold-400 text-brand-950 font-semibold shadow' : 'text-brand-100 hover:bg-white/10 hover:text-white' }}">
                                        <i class="fas {{ $icon }} w-5 text-center {{ request()->routeIs($pattern) ? '' : 'text-brand-300' }}"></i>
                                        <span class="sidebar-text">{{ $label }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            @endforeach
        </nav>

        <form method="POST" action="{{ route('logout') }}" class="mt-6 pt-4 border-t border-white/10">
            @csrf
            <button type="submit" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-brand-200 hover:bg-white/10 hover:text-white">
                <i class="fas fa-right-from-bracket w-5 text-center"></i>
                <span class="sidebar-text">Sign out</span>
            </button>
        </form>
    </div>
</aside>
