<x-layouts.admin title="Buat Tagihan QRIS">
    @php
        $tz = (string) config('app.display_timezone', 'Asia/Jakarta');
    @endphp

    <div class="mx-auto max-w-3xl space-y-6">
        <!-- Header Page -->
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-2xl font-extrabold tracking-tight text-slate-800">Buat Tagihan QRIS Dinamis</h2>
                <p class="mt-1 text-xs font-medium text-slate-500">Terbitkan kode pembayaran QRIS baru untuk pesanan yang belum memiliki tagihan</p>
            </div>

            <a href="{{ route('admin.payments.index') }}"
               class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 shadow-2xs transition hover:bg-slate-50">
                <span>← Kembali ke Daftar</span>
            </a>
        </div>

        @if (session('error'))
            <div class="flex items-center gap-3 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm font-medium text-red-800 shadow-xs">
                <svg class="h-5 w-5 shrink-0 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <!-- Box Utama Form -->
        <div class="space-y-6 rounded-2xl border border-slate-100 bg-white p-6 shadow-sm">
            <!-- Info Kontrak Gateway -->
            <div class="flex items-start gap-3 rounded-xl border border-emerald-100 bg-emerald-50/70 p-4 text-xs text-emerald-950">
                <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-emerald-100 font-bold text-emerald-700">ℹ️</span>
                <div class="space-y-1">
                    <p class="font-bold text-emerald-900">
                        Kontrak Gateway Aktif: <code class="rounded bg-white px-1.5 py-0.5 font-mono text-[11px] text-emerald-700">{{ $gatewayName }}</code> ({{ $isSandbox ? 'Sandbox' : 'Production' }})
                    </p>
                    <p class="leading-relaxed text-emerald-800">
                        Nominal tagihan QRIS <strong>selalu diambil langsung dari <code class="font-mono">orders.grand_total_amount</code> di database</strong>
                        beserta rincian split per tenant. Masa berlaku maksimal <strong>{{ (int) floor($expirySeconds / 60) }} menit</strong> ({{ $expirySeconds }} detik).
                    </p>
                </div>
            </div>

            @if ($eligibleOrders->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50/50 p-10 text-center">
                    <div class="mb-2 text-3xl">🧾</div>
                    <h4 class="text-sm font-bold text-slate-700">Tidak Ada Pesanan Menunggu Tagihan</h4>
                    <p class="mt-1 text-xs text-slate-400">Semua pesanan berstatus menunggu pembayaran sudah memiliki tagihan QRIS.</p>
                </div>
            @else
                <form action="{{ route('admin.payments.store') }}" method="POST" class="space-y-5">
                    @csrf

                    <div>
                        <label for="order_id" class="mb-2 block text-xs font-bold text-slate-700">
                            Pilih Pesanan (Belum Memiliki Tagihan QRIS)
                        </label>
                        <select id="order_id" name="order_id" required
                                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-3 text-sm font-medium text-slate-800 shadow-2xs transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                            <option value="">-- Pilih Pesanan --</option>
                            @foreach ($eligibleOrders as $order)
                                @php
                                    $customerName = $order->customer_snapshot['name'] ?? $order->user?->name ?? 'Pelanggan Guest';
                                    $tenantCount = $order->tenantOrders->count();
                                @endphp
                                <option value="{{ $order->id }}" @selected((string) old('order_id') === (string) $order->id)>
                                    #{{ $order->order_number }} — {{ $customerName }} — Rp {{ number_format((int) $order->grand_total_amount, 0, ',', '.') }} ({{ $tenantCount }} toko · {{ $order->created_at?->setTimezone($tz)->format('d/m/Y H:i') }})
                                </option>
                            @endforeach
                        </select>
                        @error('order_id')
                            <p class="mt-1.5 text-xs font-semibold text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col-reverse justify-end gap-3 border-t border-slate-100 pt-5 sm:flex-row">
                        <a href="{{ route('admin.payments.index') }}"
                           class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-xs font-bold text-slate-700 transition hover:bg-slate-50">
                            Batal
                        </a>
                        <button type="submit"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-500 px-6 py-2.5 text-xs font-bold text-white shadow-md shadow-emerald-500/20 transition hover:bg-emerald-600 active:scale-95">
                            <span>⚡ Generate Tagihan QRIS</span>
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</x-layouts.admin>