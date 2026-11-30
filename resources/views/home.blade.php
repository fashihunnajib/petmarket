<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>PetMarket - Katalog Hewan dan Perlengkapan</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-zinc-50 text-zinc-900">
    <header class="border-b border-zinc-200 bg-white">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="text-2xl font-extrabold tracking-tight text-emerald-700">
                PetMarket<span class="text-zinc-900">.</span>
            </a>

            <nav class="flex flex-wrap items-center gap-5 text-sm font-medium text-zinc-600">
                <a href="{{ route('home') }}" class="text-emerald-700">Beranda</a>
                <a href="#katalog" class="hover:text-emerald-700">Katalog</a>
                <a href="{{ route('ordering.history') }}" class="hover:text-emerald-700">Pesanan Saya</a>

                @auth
                    <span class="font-semibold text-zinc-700">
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
                        <a href="{{ route('admin.dashboard') }}" class="rounded-lg bg-zinc-800 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-zinc-700">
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
                    @elseif ($myTenant->status === 'suspended')
                        <a href="{{ route('buka-toko') }}" class="rounded-lg bg-red-100 px-3 py-1.5 text-xs font-bold text-red-700 transition hover:bg-red-200">
                            Toko: Dinonaktifkan
                        </a>
                    @endif

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="hover:text-red-600">
                            Logout
                        </button>
                    </form>
                @else
                    <a href="{{ route('login', ['redirect' => '/']) }}" class="hover:text-emerald-700">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}" class="hover:text-emerald-700">
                        Daftar
                    </a>
                @endauth
            </nav>
        </div>
    </header>

    <main id="katalog">
        <livewire:catalog.public-catalog />
    </main>

    <footer class="mt-12 border-t border-zinc-200 bg-white">
        <div class="mx-auto max-w-7xl px-4 py-6 text-sm text-zinc-500 sm:px-6 lg:px-8">
            &copy; {{ date('Y') }} PetMarket &mdash; Temukan kebutuhan hewan kesayanganmu.
        </div>
    </footer>

    @livewireScripts
</body>
</html>