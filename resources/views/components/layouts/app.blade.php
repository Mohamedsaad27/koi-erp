{{--
    Authenticated application shell (docs/DESIGN.md §5).
    Desktop (>=1024px): right sidebar 264px (collapsible to 72px) + 72px header.
    Below 1024px: sidebar becomes an overlay drawer, closed by default.
--}}
@props(['title' => null])

@php($user = auth()->user())

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' | ' : '' }}{{ __('ui.app_name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen antialiased" x-data="shell" @keydown.escape.window="closeDrawer()">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:start-4 focus:top-4 focus:z-50 focus:rounded-control focus:bg-surface focus:px-4 focus:py-2">
        {{ __('ui.nav.skip_to_content') }}
    </a>

    <div class="flex min-h-screen">
        {{-- Sidebar: first in source order, so it sits on the right in RTL. --}}
        <aside
            id="app-sidebar"
            {{-- Below 1024px the closed drawer is display:none (not just off-screen), so it never widens the mobile layout viewport. --}}
            class="group/sidebar fixed inset-y-0 start-0 z-40 hidden w-[264px] flex-col bg-primary text-white transition-[width] duration-200
                   lg:sticky lg:top-0 lg:flex lg:h-screen lg:data-[collapsed=true]:w-[72px]"
            :class="drawerOpen && 'max-lg:flex!'"
            :data-collapsed="collapsed.toString()"
            aria-label="{{ __('ui.nav.label') }}"
        >
            <div class="flex h-20 shrink-0 items-center justify-between gap-2 border-b border-white/10 px-5 lg:group-data-[collapsed=true]/sidebar:justify-center lg:group-data-[collapsed=true]/sidebar:px-0">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3" title="{{ __('ui.app_name') }}">
                    <span class="flex size-10 items-center justify-center rounded-control bg-white/10 text-lg font-extrabold" aria-hidden="true">K</span>
                    <span class="lg:group-data-[collapsed=true]/sidebar:sr-only">
                        <span class="block text-lg leading-6 font-extrabold">{{ __('ui.brand') }}</span>
                        <span class="block text-helper text-white/60">{{ __('ui.brand_subtitle') }}</span>
                    </span>
                </a>

                <button type="button" class="rounded-control p-2 text-white/80 hover:bg-white/10 lg:hidden"
                        x-ref="drawerClose" @click="closeDrawer()" aria-label="{{ __('ui.nav.close_menu') }}">
                    <x-icon name="x" />
                </button>
            </div>

            {{-- Scrolls when the menu is taller than the screen, without a visible scrollbar. --}}
            <nav class="flex-1 space-y-2 overflow-y-auto px-3 py-4 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                <x-nav-group>
                    <x-nav-link :href="route('dashboard')" icon="home" :active="request()->routeIs('dashboard')">
                        {{ __('ui.nav.dashboard') }}
                    </x-nav-link>
                </x-nav-group>

                <x-nav-group key="catalog" icon="box" :caption="__('ui.nav.groups.catalog')" :active="request()->routeIs('catalog.*', 'inventory.*')">
                    <x-nav-link nested :href="route('catalog.products.index')" icon="box" :active="request()->routeIs('catalog.products.*', 'catalog.variants.*')">
                        {{ __('ui.nav.products') }}
                    </x-nav-link>
                    <x-nav-link nested :href="route('catalog.categories.index')" icon="menu" :active="request()->routeIs('catalog.categories.*')">
                        {{ __('ui.nav.categories') }}
                    </x-nav-link>
                    <x-nav-link nested :href="route('catalog.brands.index')" icon="shield" :active="request()->routeIs('catalog.brands.*')">
                        {{ __('ui.nav.brands') }}
                    </x-nav-link>
                    <x-nav-link nested :href="route('inventory.stock.index')" icon="box" :active="request()->routeIs('inventory.stock.*')">
                        {{ __('ui.nav.stock') }}
                    </x-nav-link>
                    <x-nav-link nested :href="route('inventory.locations.index')" icon="home" :active="request()->routeIs('inventory.locations.*')">
                        {{ __('ui.nav.locations') }}
                    </x-nav-link>
                </x-nav-group>

                <x-nav-group key="purchasing" icon="receipt" :caption="__('ui.nav.groups.purchasing')" :active="request()->routeIs('purchasing.*')">
                    <x-nav-link nested :href="route('purchasing.invoices.index')" icon="receipt" :active="request()->routeIs('purchasing.invoices.*')">
                        {{ __('ui.nav.purchase_invoices') }}
                    </x-nav-link>
                </x-nav-group>

                <x-nav-group key="sales" icon="wallet" :caption="__('ui.nav.groups.sales')" :active="request()->routeIs('sales.*', 'shipping.*')">
                    <x-nav-link nested :href="route('sales.wholesale.index')" icon="wallet" :active="request()->routeIs('sales.wholesale.*')">
                        {{ __('ui.nav.wholesale_sales') }}
                    </x-nav-link>
                    <x-nav-link nested :href="route('sales.orders.index')" icon="receipt" :active="request()->routeIs('sales.orders.*')">
                        {{ __('ui.nav.cod_orders') }}
                    </x-nav-link>
                    <x-nav-link nested :href="route('sales.returns.index')" icon="return" :active="request()->routeIs('sales.returns.*')">
                        {{ __('ui.nav.sales_returns') }}
                    </x-nav-link>
                    <x-nav-link nested :href="route('shipping.shipments.index')" icon="box" :active="request()->routeIs('shipping.shipments.*')">
                        {{ __('ui.nav.shipments') }}
                    </x-nav-link>
                    <x-nav-link nested :href="route('shipping.couriers.index')" icon="truck" :active="request()->routeIs('shipping.couriers.*')">
                        {{ __('ui.nav.couriers') }}
                    </x-nav-link>
                </x-nav-group>

                <x-nav-group key="partners" icon="user" :caption="__('ui.nav.groups.partners')" :active="request()->routeIs('suppliers.*', 'customers.*')">
                    <x-nav-link nested :href="route('suppliers.index')" icon="truck" :active="request()->routeIs('suppliers.*')">
                        {{ __('ui.nav.suppliers') }}
                    </x-nav-link>
                    <x-nav-link nested :href="route('customers.index')" icon="user" :active="request()->routeIs('customers.*')">
                        {{ __('ui.nav.customers') }}
                    </x-nav-link>
                </x-nav-group>

                @can('view-finance')
                    <x-nav-group key="finance" icon="chart" :caption="__('ui.nav.groups.finance')" :active="request()->routeIs('finance.*')">
                        <x-nav-link nested :href="route('finance.journals.index')" icon="receipt" :active="request()->routeIs('finance.journals.*')">
                            {{ __('ui.nav.journals') }}
                        </x-nav-link>
                        <x-nav-link nested :href="route('finance.financial-accounts.index')" icon="wallet" :active="request()->routeIs('finance.financial-accounts.*')">
                            {{ __('ui.nav.financial_accounts') }}
                        </x-nav-link>
                        <x-nav-link nested :href="route('finance.accounts.index')" icon="chart" :active="request()->routeIs('finance.accounts.*')">
                            {{ __('ui.nav.chart_of_accounts') }}
                        </x-nav-link>
                    </x-nav-group>
                @endcan

                @can('manage-users')
                    <x-nav-group key="settings" icon="shield" :caption="__('ui.nav.groups.settings')" :active="request()->routeIs('access.users.*')">
                        <x-nav-link nested :href="route('access.users.index')" icon="users" :active="request()->routeIs('access.users.*')">
                            {{ __('ui.nav.users') }}
                        </x-nav-link>
                    </x-nav-group>
                @endcan
            </nav>
        </aside>

        <div class="fixed inset-0 z-30 bg-black/40 lg:hidden" x-cloak x-show="drawerOpen" x-transition.opacity @click="closeDrawer()"></div>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-20 flex h-[72px] items-center justify-between gap-4 border-b border-line bg-surface px-4 md:px-6 xl:px-8">
                <div class="flex items-center gap-2">
                    {{-- Mobile/tablet: open drawer. --}}
                    <button type="button" class="rounded-control p-2 text-ink hover:bg-canvas lg:hidden"
                            x-ref="drawerToggle" @click="openDrawer()"
                            aria-controls="app-sidebar" :aria-expanded="drawerOpen.toString()"
                            aria-label="{{ __('ui.nav.open_menu') }}">
                        <x-icon name="menu" />
                    </button>

                    {{-- Desktop: collapse/expand sidebar. --}}
                    <button type="button" class="hidden rounded-control p-2 text-muted hover:bg-canvas hover:text-ink lg:inline-flex"
                            @click="toggleCollapsed()"
                            aria-controls="app-sidebar" :aria-expanded="(! collapsed).toString()"
                            :aria-label="collapsed ? @js(__('ui.nav.expand_sidebar')) : @js(__('ui.nav.collapse_sidebar'))"
                            aria-label="{{ __('ui.nav.collapse_sidebar') }}">
                        <x-icon name="sidebar" />
                    </button>
                </div>

                {{-- Account dropdown (logout lives here, DESIGN.md §5). --}}
                <div class="relative" x-data="dropdown" @keydown.escape.stop="close()" @click.outside="close(false)">
                    <button type="button" x-ref="trigger" @click="toggle()"
                            class="flex items-center gap-3 rounded-control p-1.5 text-start hover:bg-canvas"
                            aria-haspopup="menu" :aria-expanded="open.toString()" aria-controls="account-menu">
                        <x-avatar :name="$user->name" />
                        <span class="hidden min-w-0 sm:block">
                            <span class="block truncate text-body leading-5 font-bold text-heading">{{ $user->name }}</span>
                            <span class="block text-helper leading-5 text-muted">{{ $user->role->label() }}</span>
                        </span>
                        <x-icon name="chevron-down" class="size-4 text-muted" />
                    </button>

                    <div id="account-menu" x-ref="menu" x-cloak x-show="open" x-transition.origin.top.left role="menu"
                         class="absolute end-0 top-full z-30 mt-2 w-64 rounded-card border border-line bg-surface py-2 shadow-lg">
                        <div class="border-b border-line px-4 pb-3">
                            <p class="truncate font-bold text-heading">{{ $user->name }}</p>
                            <p class="truncate text-helper text-muted"><bdi dir="ltr">{{ $user->email }}</bdi></p>
                        </div>
                        <form method="POST" action="{{ route('access.logout') }}" class="pt-2">
                            @csrf
                            <button type="submit" role="menuitem"
                                    class="flex w-full items-center gap-3 px-4 py-2.5 text-body text-ink hover:bg-canvas focus:bg-canvas">
                                <x-icon name="logout" class="size-[18px] text-muted" />
                                {{ __('ui.account.logout') }}
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            <main id="main" class="mx-auto w-full max-w-[1800px] flex-1 px-4 py-6 md:px-6 xl:px-8 xl:py-8">
                <x-flash />
                {{ $slot }}
            </main>
        </div>
    </div>
</body>
</html>
