@props(['title' => 'Super Admin Panel'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="antialiased">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 font-sans">
    <div x-data="{ open: false }" class="flex min-h-screen">

        <!-- Overlay Mobile Sidebar -->
        <div x-show="open"
             x-transition.opacity
             @click="open = false"
             class="fixed inset-0 z-20 bg-slate-900/50 backdrop-blur-xs lg:hidden"
             style="display: none;"></div>

        <!-- SIDEBAR (Serasi dengan Tenant Panel - Dark Theme) -->
        <aside :class="open ? 'translate-x-0' : '-translate-x-full'"
               class="fixed inset-y-0 left-0 z-30 flex w-64 shrink-0 transform flex-col justify-between bg-[#121212] p-5 text-zinc-300 shadow-xl transition-transform duration-200 lg:static lg:translate-x-0">

            <div>
                <!-- Brand / Logo PetMarket -->
                <div class="mb-8 flex items-center gap-3 px-2">
                    <div class="flex h-10 w-10 items-center justify-center rounded-full border border-emerald-500/40 bg-emerald-500/20 text-xl font-bold text-emerald-400">
                        🐾
                    </div>
                    <div>
                        <h1 class="text-lg font-bold leading-none text-white">PetMarket</h1>
                        <span class="text-xs font-medium text-emerald-400">Super Admin Panel</span>
                    </div>
                </div>

                <div class="mb-2 px-3.5 text-[11px] font-semibold tracking-wider text-zinc-500 uppercase">
                    Menu Pengelola
                </div>

                <!-- Navigation Links -->
                <nav class="flex flex-col gap-1.5 text-sm font-medium">
                    <!-- Manajemen Dashboard -->
                    <a href="{{ route('admin.dashboard') }}"
                       class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 transition-all {{ request()->routeIs('admin.dashboard') ? 'border-l-4 border-emerald-500 bg-emerald-500/10 font-semibold text-emerald-400' : 'text-zinc-400 hover:bg-zinc-800/60 hover:text-white' }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                        </svg>
                        <span>Manajemen Dashboard</span>
                    </a>

                    <!-- Manajemen Tenant -->
                    <a href="{{ route('admin.tenants.index') }}"
                       class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 transition-all {{ request()->routeIs('admin.tenants.*') ? 'border-l-4 border-emerald-500 bg-emerald-500/10 font-semibold text-emerald-400' : 'text-zinc-400 hover:bg-zinc-800/60 hover:text-white' }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                        <span>Manajemen Tenant</span>
                    </a>

                    <!-- Pembayaran QRIS -->
                    <a href="{{ route('admin.payments.index') }}"
                       class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 transition-all {{ request()->routeIs('admin.payments.*') ? 'border-l-4 border-emerald-500 bg-emerald-500/10 font-semibold text-emerald-400' : 'text-zinc-400 hover:bg-zinc-800/60 hover:text-white' }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
                        </svg>
                        <span>Pembayaran QRIS</span>
                    </a>

                    <!-- Verifikasi Dana -->
                    <a href="{{ route('admin.withdrawals.index') }}"
                       class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 transition-all {{ request()->routeIs('admin.withdrawals.*') ? 'border-l-4 border-emerald-500 bg-emerald-500/10 font-semibold text-emerald-400' : 'text-zinc-400 hover:bg-zinc-800/60 hover:text-white' }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                        <span>Verifikasi Dana</span>
                    </a>

                    <!-- Pengaturan -->
                    <a href="{{ url('/admin/settings') }}"
                       class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 transition-all {{ request()->is('admin/settings*') ? 'border-l-4 border-emerald-500 bg-emerald-500/10 font-semibold text-emerald-400' : 'text-zinc-400 hover:bg-zinc-800/60 hover:text-white' }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <span>Pengaturan</span>
                    </a>
                </nav>
            </div>

            <!-- Profile & Logout Footer di Bawah Sidebar -->
            <div class="flex items-center justify-between border-t border-zinc-800 pt-4">
                <div class="flex items-center gap-3 overflow-hidden">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-500/20 font-bold text-emerald-400">
                        🛡️
                    </div>
                    <div class="min-w-0">
                        <div class="truncate text-sm font-semibold text-white">
                            {{ auth()->user()->name ?? 'Super Admin' }}
                        </div>
                        <div class="text-[11px] text-zinc-500">Pengelola Platform</div>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg p-1.5 text-zinc-400 transition-colors hover:bg-zinc-800 hover:text-red-400" title="Keluar">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                    </button>
                </form>
            </div>
        </aside>

        <!-- MAIN CONTENT CONTAINER -->
        <div class="flex min-w-0 flex-1 flex-col overflow-y-auto">

            <!-- TOPBAR / HEADER -->
            <header class="sticky top-0 z-10 flex h-16 items-center justify-between border-b border-slate-200 bg-white px-6 shadow-xs">
                <div class="flex items-center gap-3">
                    <!-- Toggle Sidebar Mobile -->
                    <button type="button" @click="open = !open" class="inline-flex items-center justify-center rounded-lg p-2 text-slate-500 hover:bg-slate-100 lg:hidden">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>

                    <div>
                        <h2 class="text-base font-bold text-slate-800">{{ $title }}</h2>
                    </div>
                </div>

                <!-- Right Header Actions -->
                <div class="flex items-center gap-4">
                    <span class="hidden items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 sm:inline-flex">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        Administrator
                    </span>

                    <div class="flex items-center gap-2.5 border-l border-slate-200 pl-4">
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-500/15 text-sm font-bold text-emerald-700">
                            🛡️
                        </div>
                        <span class="hidden text-sm font-semibold text-slate-700 md:inline">
                            {{ auth()->user()->name ?? 'Super Admin' }}
                        </span>
                    </div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600">
                            Keluar
                        </button>
                    </form>
                </div>
            </header>

            <!-- MAIN CONTENT AREA ($slot) -->
            <main class="flex-1 bg-slate-50 p-6">
                <div class="mx-auto max-w-7xl">
                    {{ $slot }}
                </div>
            </main>

        </div>
    </div>

    @stack('scripts')
    @fluxScripts
</body>
</html>