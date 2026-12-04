<x-layouts.admin title="Pengaturan Platform">
    <div class="space-y-6">
        <!-- Header Page -->
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-2xl font-extrabold tracking-tight text-slate-800">Pengaturan Platform & Komisi</h2>
                <p class="mt-1 text-xs font-medium text-slate-500">Atur skema potongan komisi, tarif pajak, biaya layanan, dan parameter operasional</p>
            </div>
        </div>

        <!-- Alert Flash Message -->
        @if (session('status'))
            <div class="flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-800 shadow-xs">
                <svg class="h-5 w-5 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <!-- Form Pengaturan Platform -->
        <form action="{{ route('admin.settings.update') }}" method="POST" class="space-y-6">
            @csrf

            <!-- SEKSI 1: SKEMA POTONGAN KOMISI TRANSAKSI -->
            <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-sm space-y-5">
                <div class="border-b border-slate-100 pb-4">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-50 text-xs font-extrabold text-emerald-600">1</span>
                        <h3 class="text-base font-bold text-slate-800">Skema Potongan Komisi Transaksi & Keuangan</h3>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">
                        Tentukan nilai persentase potongan platform dari setiap transaksi yang berhasil diselesaikan.
                    </p>
                </div>

                <!-- Info Banner -->
                <div class="flex items-start gap-3 rounded-xl border border-emerald-100 bg-emerald-50/60 p-3.5 text-xs text-emerald-900">
                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>
                        Perubahan komisi, pajak, dan biaya layanan langsung diterapkan pada keranjang, checkout, tagihan QRIS, serta pesanan baru. Pesanan lama tetap menggunakan tarif snapshot saat transaksi dibuat.
                    </span>
                </div>

                <div class="grid gap-5 pt-1 sm:grid-cols-3">
                    <!-- Nilai Potongan Komisi Platform -->
                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-slate-700">
                            Nilai Potongan Komisi Platform (%)
                        </label>
                        <div class="relative">
                            <input
                                type="number"
                                step="0.01"
                                name="platform_commission_rate"
                                value="{{ old('platform_commission_rate', $settings['platform_commission_rate']) }}"
                                class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-3.5 pr-9 text-sm font-semibold text-slate-800 shadow-2xs transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                                required
                            >
                            <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-xs font-bold text-slate-400">%</span>
                        </div>
                        @error('platform_commission_rate')
                            <span class="mt-1 block text-xs text-red-500">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- Tarif Pajak Standard / PPN -->
                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-slate-700">
                            Tarif Pajak Standar / PPN (%)
                        </label>
                        <div class="relative">
                            <input
                                type="number"
                                step="0.01"
                                name="tax_rate"
                                value="{{ old('tax_rate', $settings['tax_rate']) }}"
                                class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-3.5 pr-9 text-sm font-semibold text-slate-800 shadow-2xs transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                                required
                            >
                            <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-xs font-bold text-slate-400">%</span>
                        </div>
                        @error('tax_rate')
                            <span class="mt-1 block text-xs text-red-500">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- Biaya Layanan Aplikasi -->
                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-slate-700">
                            Biaya Layanan Aplikasi (%)
                        </label>
                        <div class="relative">
                            <input
                                type="number"
                                step="0.01"
                                name="service_fee_rate"
                                value="{{ old('service_fee_rate', $settings['service_fee_rate']) }}"
                                class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-3.5 pr-9 text-sm font-semibold text-slate-800 shadow-2xs transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                                required
                            >
                            <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-xs font-bold text-slate-400">%</span>
                        </div>
                        @error('service_fee_rate')
                            <span class="mt-1 block text-xs text-red-500">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- SEKSI 2: PENGATURAN OPERASIONAL & API KEY -->
            <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-sm space-y-5">
                <div class="border-b border-slate-100 pb-4">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-blue-50 text-xs font-extrabold text-blue-600">2</span>
                        <h3 class="text-base font-bold text-slate-800">Parameter Operasional & API Key Pihak Ketiga</h3>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">
                        Konfigurasi batas pengiriman toko dan integrasi payment gateway.
                    </p>
                </div>

                <div class="grid gap-5 pt-1 sm:grid-cols-2">
                    <!-- Radius Pengiriman -->
                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-slate-700">
                            Batas Maksimal Radius Pengiriman (KM)
                        </label>
                        <div class="relative">
                            <input
                                type="number"
                                step="0.1"
                                name="max_delivery_radius_km"
                                value="{{ old('max_delivery_radius_km', $settings['max_delivery_radius_km']) }}"
                                class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-3.5 pr-11 text-sm font-semibold text-slate-800 shadow-2xs transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                                required
                            >
                            <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-xs font-bold text-slate-400">KM</span>
                        </div>
                        @error('max_delivery_radius_km')
                            <span class="mt-1 block text-xs text-red-500">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- Payment Gateway Placeholder -->
                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-slate-700">
                            Payment Gateway (Server Key)
                        </label>
                        <div class="relative">
                            <input
                                type="text"
                                value="midtrans-server-key-xxxxxxxxxx"
                                class="w-full rounded-xl border border-slate-200 bg-slate-100 py-2.5 pl-3.5 pr-20 font-mono text-xs text-slate-500 focus:outline-none"
                                disabled
                            >
                            <span class="absolute inset-y-0 right-3 flex items-center text-[10px] font-semibold text-slate-400">Terkunci</span>
                        </div>
                    </div>
                </div>

                <!-- Tombol Simpan -->
                <div class="flex justify-end border-t border-slate-100 pt-5">
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-emerald-500 px-6 py-3 text-xs font-bold text-white shadow-md shadow-emerald-500/20 transition hover:bg-emerald-600 active:scale-95">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>Simpan Pengaturan Platform</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</x-layouts.admin>