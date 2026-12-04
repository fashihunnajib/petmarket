<x-layouts.admin title="Manajemen & Verifikasi Tenant">
    <div class="space-y-6">
        <!-- Header Page & Tombol Tambah Tenant -->
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-2xl font-extrabold tracking-tight text-slate-800">Manajemen & Verifikasi Tenant</h2>
                <p class="mt-1 text-xs font-medium text-slate-500">Kelola pendaftaran toko, verifikasi status aktif, dan informasi pemilik toko</p>
            </div>
            <a href="{{ route('admin.tenants.create') }}"
               class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-500 px-5 py-3 text-xs font-bold text-white shadow-md shadow-emerald-500/20 transition hover:bg-emerald-600 active:scale-95 whitespace-nowrap">
                <span class="text-base font-bold leading-none">+</span>
                <span>Tambah Tenant</span>
            </a>
        </div>

        <!-- Ringkasan Mini Status Tenant -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-slate-500">Total Tenant</span>
                    <div class="mt-1 text-2xl font-extrabold text-slate-900">{{ $totalTenants ?? $tenants->total() }}</div>
                </div>
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-600 font-bold">🏪</div>
            </div>
            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-slate-500">Toko Aktif</span>
                    <div class="mt-1 text-2xl font-extrabold text-emerald-600">{{ $activeTenants ?? 0 }}</div>
                </div>
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 font-bold">✅</div>
            </div>
            <div class="rounded-2xl border border-slate-100 bg-white p-4 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold text-slate-500">Menunggu Verifikasi</span>
                    <div class="mt-1 text-2xl font-extrabold text-amber-600">{{ $pendingTenants ?? 0 }}</div>
                </div>
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600 font-bold">⏳</div>
            </div>
        </div>

        @if (session('status'))
            <div class="flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-800 shadow-xs">
                <svg class="h-5 w-5 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <!-- Box Utama Tabel & Pencarian Tenant -->
        <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-sm space-y-5">
            <!-- Bar Pencarian -->
            <form method="GET" action="{{ route('admin.tenants.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <div class="relative flex-1">
                    <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-slate-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </span>
                    <input type="text"
                           id="search"
                           name="search"
                           value="{{ $search ?? request('search') }}"
                           placeholder="Cari nama toko, kode (#SHOP-...), atau slug..."
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-10 pr-4 text-xs font-medium text-slate-800 placeholder-slate-400 transition focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="rounded-xl bg-emerald-500 px-5 py-2.5 text-xs font-bold text-white shadow-xs transition hover:bg-emerald-600">
                        Cari Tenant
                    </button>
                    @if(($search ?? request('search')) !== '' && ($search ?? request('search')) !== null)
                        <a href="{{ route('admin.tenants.index') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50">
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            <!-- Tabel Tenant -->
            <div class="overflow-x-auto rounded-xl border border-slate-100">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="px-4 py-3.5">ID Tenant</th>
                            <th class="px-4 py-3.5">Nama Toko</th>
                            <th class="px-4 py-3.5">Pemilik</th>
                            <th class="px-4 py-3.5 text-center">Status Toko</th>
                            <th class="px-4 py-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse ($tenants as $tenant)
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <span class="rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs font-bold text-slate-700">
                                        #{{ $tenant->code }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <a href="{{ route('admin.tenants.show', $tenant) }}" class="font-bold text-slate-900 hover:text-emerald-600 transition">
                                        {{ $tenant->name }}
                                    </a>
                                    <div class="text-[11px] text-slate-400">/{{ $tenant->slug }}</div>
                                </td>
                                <td class="px-4 py-3.5 text-xs font-medium text-slate-600">
                                    {{ $tenant->owner_name ?? $tenant->users?->first()?->name ?? 'Pemilik' }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center justify-center gap-2.5">
                                        <!-- Indikator Status -->
                                        <span class="h-2.5 w-2.5 rounded-full {{ $tenant->status === 'active' ? 'bg-emerald-500 ring-4 ring-emerald-500/15' : 'bg-red-500 ring-4 ring-red-500/15' }}"></span>

                                        <!-- Sakelar Form ON / OFF -->
                                        <div class="inline-flex rounded-full border border-slate-200 bg-slate-100 p-0.5">
                                            <!-- Tombol ON -->
                                            <form method="POST" action="{{ route('admin.tenants.status', $tenant) }}" class="inline">
                                                @csrf
                                                <input type="hidden" name="status" value="active">
                                                <button type="submit"
                                                        class="rounded-full px-3 py-1 text-[11px] font-bold transition {{ $tenant->status === 'active' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-500 hover:text-slate-900' }}">
                                                    ON
                                                </button>
                                            </form>

                                            <!-- Tombol OFF -->
                                            <form method="POST" action="{{ route('admin.tenants.status', $tenant) }}" class="inline">
                                                @csrf
                                                <input type="hidden" name="status" value="suspended">
                                                <button type="submit"
                                                        class="rounded-full px-3 py-1 text-[11px] font-bold transition {{ $tenant->status !== 'active' ? 'bg-red-600 text-white shadow-xs' : 'text-slate-500 hover:text-slate-900' }}">
                                                    OFF
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center justify-center gap-2">
                                        <!-- Tombol Edit -->
                                        <a href="{{ route('admin.tenants.edit', $tenant) }}"
                                           class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-2xs transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700">
                                            Edit
                                        </a>
                                        <!-- Tombol Hapus -->
                                        <form action="{{ route('admin.tenants.destroy', $tenant) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus tenant {{ $tenant->name }}?');" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="rounded-lg border border-red-200 bg-red-50/70 px-3 py-1.5 text-xs font-semibold text-red-600 transition hover:bg-red-100">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 text-center">
                                    <div class="text-3xl mb-2">🏪</div>
                                    <div class="text-sm font-bold text-slate-700">Belum ada tenant yang cocok</div>
                                    <p class="text-xs text-slate-400 mt-1">Coba kata kunci pencarian lain atau tambahkan tenant baru.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Catatan Interaksi -->
            <div class="flex items-start gap-2.5 rounded-xl border border-slate-100 bg-slate-50 p-3.5 text-xs text-slate-600">
                <span class="font-bold text-emerald-600">Info:</span>
                <span>Klik sakelar <strong>[ON/OFF]</strong> untuk mengaktifkan atau menonaktifkan toko secara instan beserta pengiriman notifikasi email otomatis ke pemilik toko.</span>
            </div>

            <div>
                {{ $tenants->links() }}
            </div>
        </div>
    </div>
</x-layouts.admin>