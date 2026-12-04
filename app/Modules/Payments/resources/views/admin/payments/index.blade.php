<x-layouts.admin title="Pembayaran QRIS">
    @php
        $tz = (string) config('app.display_timezone', 'Asia/Jakarta');
    @endphp

    <div class="space-y-6">
        <!-- Header Page -->
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-2xl font-extrabold tracking-tight text-slate-800">Manajemen Pembayaran QRIS</h2>
                <p class="mt-1 text-xs font-medium text-slate-500">Pantau tagihan QRIS, status pelunasan pelanggan, dan attempt gateway</p>
            </div>

            <a href="{{ route('admin.payments.create') }}"
               class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-emerald-500 px-5 py-3 text-xs font-bold text-white shadow-md shadow-emerald-500/20 transition hover:bg-emerald-600 active:scale-95">
                <span class="text-base font-bold leading-none">+</span>
                <span>Buat Tagihan QRIS</span>
                @if ($unpaidOrdersWithoutPayment > 0)
                    <span class="rounded-full bg-white/20 px-2 py-0.5 text-[11px] font-extrabold">
                        {{ $unpaidOrdersWithoutPayment }}
                    </span>
                @endif
            </a>
        </div>

        <!-- Flash Messages -->
        @if (session('status'))
            <div class="flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-800 shadow-xs">
                <svg class="h-5 w-5 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="flex items-center gap-3 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm font-medium text-red-800 shadow-xs">
                <svg class="h-5 w-5 shrink-0 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        {{-- Kartu Ringkasan KPI --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <!-- Total Transaksi -->
            <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm transition hover:shadow-md">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Total Transaksi</span>
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
                        </svg>
                    </div>
                </div>
                <div class="mt-3 text-3xl font-extrabold text-slate-900">{{ $totalPayments }}</div>
                <div class="mt-2 truncate text-xs font-medium text-slate-500">
                    Gateway: <span class="font-semibold text-slate-700">{{ $gatewayName }}</span>
                </div>
            </div>

            <!-- Menunggu Bayar -->
            <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm transition hover:shadow-md">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Menunggu Bayar</span>
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
                <div class="mt-3 text-3xl font-extrabold text-amber-600">{{ $totalPending }}</div>
                <div class="mt-2 flex items-center gap-1.5 text-xs font-medium text-amber-600">
                    <span class="inline-block h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                    <span>Status Pending</span>
                </div>
            </div>

            <!-- Lunas / Settled -->
            <div class="rounded-2xl border border-emerald-500/20 bg-gradient-to-br from-emerald-600 to-teal-700 p-5 text-white shadow-md shadow-emerald-600/15">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-emerald-100">Lunas / Settled</span>
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15 text-white">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
                <div class="mt-3 text-3xl font-extrabold">{{ $totalPaid }}</div>
                <div class="mt-2 truncate text-xs font-bold text-emerald-100">
                    Rp {{ number_format($totalSettledAmount, 0, ',', '.') }}
                </div>
            </div>

            <!-- Gagal / Kedaluwarsa -->
            <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm transition hover:shadow-md">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Gagal / Kedaluwarsa</span>
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-red-50 text-red-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
                <div class="mt-3 text-3xl font-extrabold text-red-600">{{ $totalFailedOrExpired }}</div>
                <div class="mt-2 text-xs font-medium text-slate-500">
                    Mode: <span class="font-bold text-slate-700">{{ $isSandbox ? 'SANDBOX' : 'PRODUCTION' }}</span>
                </div>
            </div>
        </div>

        {{-- Filter & Tabel --}}
        <div class="space-y-5 rounded-2xl border border-slate-100 bg-white p-6 shadow-sm">
            <div class="flex flex-col gap-4 border-b border-slate-100 pb-4 xl:flex-row xl:items-center xl:justify-between">
                <!-- Filter Tabs -->
                <div class="flex flex-wrap items-center gap-1.5">
                    @php
                        $tabs = [
                            'all' => 'Semua',
                            'pending' => 'Pending',
                            'paid' => 'Lunas (Paid)',
                            'needs_review' => 'Perlu Tinjau',
                            'settlement_failed' => 'Gagal Settle',
                            'refunded' => 'Refund',
                            'failed' => 'Gagal / Batal',
                            'expired' => 'Kedaluwarsa',
                        ];
                    @endphp
                    @foreach ($tabs as $key => $label)
                        <a href="{{ route('admin.payments.index', ['status' => $key, 'search' => $search]) }}"
                           class="rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $currentStatus === $key ? 'bg-emerald-500 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>

                <!-- Search Form -->
                <form method="GET" action="{{ route('admin.payments.index') }}" class="flex items-center gap-2">
                    @if ($currentStatus !== 'all')
                        <input type="hidden" name="status" value="{{ $currentStatus }}">
                    @endif
                    <div class="relative flex-1 sm:w-64">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </span>
                        <input type="text" name="search" value="{{ $search }}"
                               placeholder="Cari ref PAY-, no. order, pemesan..."
                               class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2 pl-9 pr-3 text-xs font-medium text-slate-800 placeholder-slate-400 transition focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                    </div>
                    <button type="submit"
                            class="rounded-xl bg-emerald-500 px-4 py-2 text-xs font-bold text-white shadow-2xs transition hover:bg-emerald-600">
                        Cari
                    </button>
                    @if ($search !== '')
                        <a href="{{ route('admin.payments.index', ['status' => $currentStatus]) }}"
                           class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-50">
                            Reset
                        </a>
                    @endif
                </form>
            </div>

            <!-- Tabel Transaksi QRIS -->
            <div class="overflow-x-auto rounded-xl border border-slate-100">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="px-4 py-3.5">Referensi / Order</th>
                            <th class="px-4 py-3.5">Pelanggan &amp; Split</th>
                            <th class="px-4 py-3.5 text-right">Nominal</th>
                            <th class="px-4 py-3.5 text-center">Attempt Terakhir</th>
                            <th class="px-4 py-3.5 text-center">Status</th>
                            <th class="px-4 py-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse ($payments as $payment)
                            @php
                                $order = $payment->order;
                                $attempt = $payment->latestAttempt;
                                $attemptExpired = $attempt !== null && ($attempt->status === 'expired' || ($attempt->status === 'pending' && $attempt->isExpired()));
                                $customerName = $order?->customer_snapshot['name'] ?? $order?->user?->name ?? 'Pelanggan Guest';
                                $tenantCount = $order ? $order->tenantOrders->count() : 0;
                            @endphp
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="px-4 py-3.5">
                                    <div class="font-mono text-xs font-bold text-slate-900">{{ $payment->payment_reference }}</div>
                                    <div class="mt-0.5 text-xs text-slate-600">
                                        Order: <span class="font-semibold text-slate-800">#{{ $order?->order_number ?? '-' }}</span>
                                    </div>
                                    <div class="text-[11px] text-slate-400">
                                        {{ $payment->created_at?->setTimezone($tz)->format('d/m/Y H:i') }} WIB
                                    </div>
                                </td>

                                <td class="px-4 py-3.5">
                                    <div class="text-xs font-bold text-slate-900">{{ $customerName }}</div>
                                    <div class="mt-0.5 text-[11px] text-slate-500">
                                        {{ $tenantCount }} toko &middot; Mode {{ $order?->service_mode === 'pickup' ? 'Pre-Order / Pick-up' : 'Delivery' }}
                                    </div>
                                </td>

                                <td class="px-4 py-3.5 text-right whitespace-nowrap font-extrabold text-slate-900">
                                    Rp {{ number_format((int) $payment->amount, 0, ',', '.') }}
                                </td>

                                <td class="px-4 py-3.5 text-center text-xs">
                                    @if ($attempt === null)
                                        <span class="text-slate-400">Belum ada attempt</span>
                                    @elseif ($attempt->status === 'success')
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700 border border-emerald-200">
                                            Success
                                        </span>
                                    @elseif ($attemptExpired)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-bold text-amber-700 border border-amber-200">
                                            Kedaluwarsa
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full bg-blue-50 px-2.5 py-0.5 text-[11px] font-bold text-blue-700 border border-blue-200">
                                            QRIS Aktif
                                        </span>
                                        @if ($attempt->expires_at)
                                            <span class="mt-1 block text-[10px] text-slate-400">
                                                s/d {{ $attempt->expires_at->setTimezone($tz)->format('H:i') }} WIB
                                            </span>
                                        @endif
                                    @endif
                                </td>

                                <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                    @if ($payment->status === 'paid')
                                        <span class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-700">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                            Lunas
                                        </span>
                                    @elseif ($payment->status === 'pending')
                                        <span class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-[11px] font-bold text-amber-700">
                                            <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                            Pending
                                        </span>
                                    @elseif ($payment->status === 'needs_review')
                                        <span class="inline-flex items-center gap-1 rounded-full border border-amber-300 bg-amber-50 px-2.5 py-1 text-[11px] font-bold text-amber-800">
                                            Perlu Tinjau
                                        </span>
                                    @elseif ($payment->status === 'settlement_failed')
                                        <span class="inline-flex items-center gap-1 rounded-full border border-orange-300 bg-orange-50 px-2.5 py-1 text-[11px] font-bold text-orange-800">
                                            Gagal Settle
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full border border-red-200 bg-red-50 px-2.5 py-1 text-[11px] font-bold text-red-700">
                                            {{ ucfirst(str_replace('_', ' ', $payment->status)) }}
                                        </span>
                                    @endif
                                </td>

                                <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                    <div class="inline-flex flex-wrap items-center justify-center gap-2">
                                        <a href="{{ route('admin.payments.show', $payment) }}"
                                           class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 shadow-2xs transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700">
                                            Detail / QRIS
                                        </a>

                                        @if ($payment->status === 'pending' && $order?->isAwaitingPayment())
                                            <form action="{{ route('admin.payments.destroy', $payment) }}" method="POST"
                                                  onsubmit="return confirm('Batalkan pembayaran & pesanan #{{ $order->order_number }}? Stok produk akan dikembalikan.');"
                                                  class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="rounded-lg border border-red-200 bg-red-50/70 px-3 py-1.5 text-xs font-bold text-red-600 transition hover:bg-red-100">
                                                    Batalkan
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center">
                                    <div class="mb-2 text-3xl">💳</div>
                                    <div class="text-sm font-bold text-slate-700">Belum ada transaksi pembayaran QRIS</div>
                                    <p class="mt-1 text-xs text-slate-400">Transaksi yang sesuai dengan filter atau pencarian akan muncul di sini.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($payments->hasPages())
                <div class="pt-2">
                    {{ $payments->links() }}
                </div>
            @endif
        </div>
    </div>
</x-layouts.admin>