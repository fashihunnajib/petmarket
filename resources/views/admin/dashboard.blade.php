<x-layouts.admin title="Manajemen Dashboard">
    <div class="space-y-6">
        <!-- Header Page -->
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-2xl font-extrabold tracking-tight text-slate-800">Dashboard Ringkasan</h2>
                <p class="mt-1 text-xs font-medium text-slate-500">Pantau performa toko, transaksi harian, dan komisi platform secara real-time</p>
            </div>
            <div class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-600 shadow-xs">
                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                <span>Update Terkini</span>
            </div>
        </div>

        <!-- 4 KPI Cards Grid -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <!-- Total Tenant -->
            <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm transition hover:shadow-md">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Total Tenant</span>
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                    </div>
                </div>
                <div class="mt-3 text-3xl font-extrabold text-slate-900">{{ $totalTenants ?? 0 }}</div>
                <div class="mt-2 flex items-center gap-1.5 text-xs font-medium text-emerald-600">
                    <span class="inline-block h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                    <span>{{ $activeTenants ?? 0 }} Toko Aktif</span>
                </div>
            </div>

            <!-- TRX Hari Ini -->
            <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm transition hover:shadow-md">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Transaksi Hari Ini</span>
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
                <div class="mt-3 text-3xl font-extrabold text-slate-900">{{ $todayTransactions ?? $totalOrders ?? 0 }}</div>
                <div class="mt-2 flex items-center gap-1.5 text-xs font-medium text-blue-600">
                    <span class="inline-block h-1.5 w-1.5 rounded-full bg-blue-500"></span>
                    <span>Pesanan Berhasil</span>
                </div>
            </div>

            <!-- Pending -->
            <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm transition hover:shadow-md">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Menunggu / Pending</span>
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
                <div class="mt-3 text-3xl font-extrabold text-slate-900">{{ $pendingOrders ?? 0 }}</div>
                <div class="mt-2 flex items-center gap-1.5 text-xs font-medium text-amber-600">
                    <span class="inline-block h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                    <span>Dalam Antrean</span>
                </div>
            </div>

            <!-- Komisi Platform -->
            <div class="rounded-2xl border border-emerald-500/20 bg-gradient-to-br from-emerald-600 to-teal-700 p-5 text-white shadow-md shadow-emerald-600/15">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-emerald-100">Komisi Platform</span>
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15 text-white">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
                <div class="mt-3 truncate text-2xl font-extrabold sm:text-3xl">
                    Rp {{ isset($platformCommission) ? number_format($platformCommission, 0, ',', '.') : '0' }}
                </div>
                <div class="mt-2 text-xs font-medium text-emerald-100/90">
                    Akumulasi Pendapatan Bersih
                </div>
            </div>
        </div>

        <!-- Grafik Transaksi Section -->
        <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-sm">
            <div class="mb-5 flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
                <div>
                    <h3 class="text-base font-bold text-slate-800">Grafik Transaksi & Pendapatan 30 Hari Terakhir</h3>
                    <p class="text-xs text-slate-500">Perbandingan volume transaksi harian dan komisi platform</p>
                </div>
            </div>

            <div class="h-72 w-full">
                <canvas id="adminChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Script Chart.js -->
    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const ctx = document.getElementById('adminChart');
            if (ctx) {
                new Chart(ctx, {
                    data: {
                        labels: @json($chartLabels),
                        datasets: [
                            {
                                type: 'line',
                                label: 'Komisi Platform (Rp)',
                                data: @json($chartCommissions),
                                borderColor: '#059669',
                                backgroundColor: 'rgba(16, 185, 129, 0.12)',
                                borderWidth: 2.5,
                                pointBackgroundColor: '#059669',
                                pointRadius: 3,
                                fill: true,
                                tension: 0.35,
                                yAxisID: 'y1'
                            },
                            {
                                type: 'bar',
                                label: 'Jumlah Transaksi',
                                data: @json($chartTransactions),
                                backgroundColor: 'rgba(59, 130, 246, 0.25)',
                                borderColor: '#3b82f6',
                                borderWidth: 1,
                                borderRadius: 6,
                                yAxisID: 'y'
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: {
                            mode: 'index',
                            intersect: false,
                        },
                        plugins: {
                            legend: {
                                position: 'top',
                                labels: {
                                    usePointStyle: true,
                                    boxWidth: 8,
                                    font: { size: 12, weight: '600' }
                                }
                            }
                        },
                        scales: {
                            x: {
                                grid: { display: false },
                                ticks: { font: { size: 11 }, color: '#64748b' }
                            },
                            y: {
                                type: 'linear',
                                display: true,
                                position: 'left',
                                beginAtZero: true,
                                grid: { color: '#f1f5f9' },
                                ticks: { font: { size: 11 }, color: '#64748b' },
                                title: { display: true, text: 'Jumlah Transaksi', font: { size: 11, weight: '600' }, color: '#475569' }
                            },
                            y1: {
                                type: 'linear',
                                display: true,
                                position: 'right',
                                beginAtZero: true,
                                grid: { drawOnChartArea: false },
                                ticks: { font: { size: 11 }, color: '#64748b' },
                                title: { display: true, text: 'Pendapatan (Rp)', font: { size: 11, weight: '600' }, color: '#475569' }
                            }
                        }
                    }
                });
            }
        });
    </script>
    @endpush
</x-layouts.admin>