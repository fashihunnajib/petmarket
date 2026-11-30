@props(['title' => 'Pelanggan'])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="antialiased">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen bg-zinc-50 text-zinc-900 dark:bg-zinc-950 dark:text-zinc-100">
    <div class="mx-auto flex min-h-screen w-full max-w-7xl flex-col">

        <header class="sticky top-0 z-10 flex min-h-14 items-center gap-2 border-b border-zinc-200 bg-white/90 px-4 sm:px-6 lg:px-8 backdrop-blur dark:border-zinc-800 dark:bg-zinc-900/90">
            <a href="{{ route('home') }}" class="text-base font-extrabold text-emerald-700 hover:text-emerald-800 dark:text-emerald-400">PetMarket</a>
            <span class="text-zinc-300 dark:text-zinc-700">/</span>
            <span class="text-base font-semibold">{{ $title }}</span>

            <div class="ms-auto flex items-center gap-3 text-sm font-medium">
                <a href="{{ route('ordering.history') }}"
                   class="text-zinc-600 hover:text-emerald-600 dark:text-zinc-300">
                    Pesanan Saya
                </a>

                @guest
                    <a href="{{ route('login', ['redirect' => request()->getPathInfo()]) }}"
                       class="text-zinc-600 hover:text-emerald-600 dark:text-zinc-300">
                        Masuk
                    </a>

                    <a href="{{ route('register') }}"
                       class="rounded-lg bg-emerald-600 px-3 py-2 text-white hover:bg-emerald-700">
                        Daftar
                    </a>
                @else
                    <span class="text-zinc-600 dark:text-zinc-300">
                        {{ auth()->user()->name }}
                    </span>

                    @php
                        $myTenant = \Illuminate\Support\Facades\DB::table('user_tenant_roles')
                            ->join('tenants', 'tenants.id', '=', 'user_tenant_roles.tenant_id')
                            ->where('user_tenant_roles.user_id', auth()->id())
                            ->whereNull('tenants.deleted_at')
                            ->select('tenants.status', 'tenants.name', 'tenants.slug', 'tenants.id')
                            ->first();
                    @endphp

                    @if (auth()->user()->hasRole('admin'))
                        <a href="{{ route('admin.dashboard') }}" class="rounded-lg bg-zinc-800 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-zinc-700 dark:bg-zinc-700">
                            Panel Admin
                        </a>
                    @elseif (! $myTenant)
                        <a href="{{ route('buka-toko') }}" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-emerald-700">
                            + Buka Toko
                        </a>
                    @elseif ($myTenant->status === 'pending')
                        <a href="{{ route('buka-toko') }}" class="rounded-lg bg-amber-100 px-3 py-1.5 text-xs font-bold text-amber-800 transition hover:bg-amber-200">
                            Toko: Menunggu Verifikasi
                        </a>
                    @elseif ($myTenant->status === 'active')
                        <a href="{{ route('tenant.dashboard', ['tenant' => $myTenant->slug ?? $myTenant->id]) }}" class="rounded-lg bg-emerald-100 px-3 py-1.5 text-xs font-bold text-emerald-800 transition hover:bg-emerald-200">
                            Dashboard Toko ({{ $myTenant->name }})
                        </a>
                    @endif
                @endguest
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-6 lg:p-8">{{ $slot }}</main>
        <footer class="border-t border-zinc-200 p-4 text-center text-xs text-zinc-500 dark:border-zinc-800 dark:text-zinc-400">
            {{ config('app.name') }}
        </footer>
    </div>
    @fluxScripts
</body>
</html>