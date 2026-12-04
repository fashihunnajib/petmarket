<x-layouts.admin title="Detail Pembayaran QRIS">
    @php
        $tz = (string) config('app.display_timezone', 'Asia/Jakarta');
        $order = $payment->order;
        $customerName = $order?->customer_snapshot['name'] ?? $order?->user?->name ?? 'Pelanggan Guest';
        $customerWhatsapp = $order?->customer_snapshot['whatsapp'] ?? '-';
    @endphp

    <div class="space-y-6">
        <!-- Header Page -->
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-2xl font-extrabold tracking-tight text-slate-800">Detail Pembayaran</h2>
                    <span class="rounded-lg bg-slate-200/70 px-2.5 py-1 font-mono text-xs font-bold text-slate-700">
                        {{ $payment->payment_reference }}
                    </span>
                </div>
                <p class="mt-1 text-xs font-medium text-slate-500">Rincian tagihan QRIS, pembagian dana per tenant, ledger settlement, dan log audit</p>
            </div>

            <a href="{{ route('admin.payments.index') }}"
               class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 shadow-2xs transition hover:bg-slate-50">
                <span>← Kembali ke Daftar</span>
            </a>
        </div>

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

        <div class="grid gap-6 lg:grid-cols-3">
            {{-- Kolom Kiri: Info Utama + Split per Tenant --}}
            <div class="space-y-6 lg:col-span-2">
                {{-- Ringkasan Payment & Order --}}
                <div class="space-y-5 rounded-2xl border border-slate-100 bg-white p-6 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Nomor Pesanan Induk</p>
                            <p class="mt-0.5 text-xl font-extrabold text-slate-900">#{{ $order?->order_number ?? '-' }}</p>
                            <p class="mt-1 font-mono text-[11px] text-slate-400">
                                Idempotency Key: {{ $payment->idempotency_key }}
                            </p>
                        </div>

                        <div>
                            @if ($payment->status === 'paid')
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">
                                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                    LUNAS (SETTLEMENT)
                                </span>
                            @elseif ($payment->status === 'pending')
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-3 py-1 text-xs font-bold text-amber-700">
                                    <span class="h-2 w-2 rounded-full bg-amber-500"></span>
                                    MENUNGGU PEMBAYARAN
                                </span>
                            @elseif ($payment->status === 'needs_review')
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-300 bg-amber-50 px-3 py-1 text-xs font-bold text-amber-800">
                                    PERLU TINJAUAN MANUAL
                                </span>
                            @elseif ($payment->status === 'settlement_failed')
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-orange-300 bg-orange-50 px-3 py-1 text-xs font-bold text-orange-800">
                                    SETTLEMENT GAGAL (MENUNGGU REPROCESS)
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-red-200 bg-red-50 px-3 py-1 text-xs font-bold text-red-700">
                                    {{ strtoupper(str_replace('_', ' ', $payment->status)) }}
                                </span>
                            @endif
                        </div>
                    </div>

                    <dl class="grid gap-4 text-sm sm:grid-cols-2">
                        <div class="rounded-xl bg-slate-50/80 p-3.5">
                            <dt class="text-xs font-medium text-slate-500">Total Nominal (Terkunci dari Order)</dt>
                            <dd class="mt-1 text-2xl font-extrabold text-emerald-600">
                                Rp {{ number_format((int) $payment->amount, 0, ',', '.') }}
                            </dd>
                        </div>
                        <div class="rounded-xl bg-slate-50/80 p-3.5">
                            <dt class="text-xs font-medium text-slate-500">Waktu Lunas (Settled At)</dt>
                            <dd class="mt-1 font-bold text-slate-800">
                                {{ $payment->settled_at ? $payment->settled_at->setTimezone($tz)->format('d M Y, H:i:s').' WIB' : '-' }}
                            </dd>
                        </div>
                        <div class="rounded-xl bg-slate-50/80 p-3.5">
                            <dt class="text-xs font-medium text-slate-500">Pelanggan</dt>
                            <dd class="mt-1 font-bold text-slate-900">{{ $customerName }}</dd>
                            <dd class="mt-0.5 text-xs text-slate-500">WhatsApp: {{ $customerWhatsapp }}</dd>
                        </div>
                        <div class="rounded-xl bg-slate-50/80 p-3.5">
                            <dt class="text-xs font-medium text-slate-500">Gateway &amp; Mode</dt>
                            <dd class="mt-1 font-bold text-slate-900">
                                {{ $gatewayName }} ({{ $isSandbox ? 'Sandbox' : 'Production' }})
                            </dd>
                            <dd class="mt-0.5 text-xs text-slate-500">
                                Status Order: <span class="font-semibold text-slate-700">{{ $order?->status ?? '-' }}</span>
                            </dd>
                        </div>
                    </dl>
                </div>

                {{-- Rincian Split per Tenant --}}
                <div class="space-y-4 rounded-2xl border border-slate-100 bg-white p-6 shadow-sm">
                    <h3 class="text-sm font-bold text-slate-800">
                        Rincian Split Pembayaran per Tenant
                    </h3>

                    <div class="overflow-x-auto rounded-xl border border-slate-100">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-slate-100 bg-slate-50/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                    <th class="px-3.5 py-3">Toko / Sub-Order</th>
                                    <th class="px-3.5 py-3 text-center">Status</th>
                                    <th class="px-3.5 py-3 text-right">Gross</th>
                                    <th class="px-3.5 py-3 text-right">Komisi</th>
                                    <th class="px-3.5 py-3 text-right">Net Tenant</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-slate-700">
                                @forelse ($tenantOrders as $to)
                                    @php
                                        $gross = (int) ($to->subtotal_amount + $to->tax_amount + $to->service_fee_amount + $to->shipping_cost);
                                    @endphp
                                    <tr class="hover:bg-slate-50/70">
                                        <td class="px-3.5 py-3">
                                            <div class="font-bold text-slate-900">{{ $to->tenant?->name ?? 'Toko #'.$to->tenant_id }}</div>
                                            <div class="font-mono text-[11px] text-slate-400">{{ $to->order_number }}</div>
                                        </td>
                                        <td class="px-3.5 py-3 text-center">
                                            <span class="rounded-md bg-slate-100 px-2 py-0.5 font-semibold text-slate-700">
                                                {{ $to->status }}
                                            </span>
                                        </td>
                                        <td class="px-3.5 py-3 text-right font-semibold text-slate-800">
                                            Rp {{ number_format($gross, 0, ',', '.') }}
                                        </td>
                                        <td class="px-3.5 py-3 text-right font-medium text-red-600">
                                            - Rp {{ number_format((int) $to->commission_amount, 0, ',', '.') }}
                                            <span class="block text-[10px] text-slate-400">
                                                ({{ rtrim(rtrim(number_format((float) $to->commission_rate_snapshot * 100, 2, ',', '.'), '0'), ',') }}%)
                                            </span>
                                        </td>
                                        <td class="px-3.5 py-3 text-right font-extrabold text-emerald-600">
                                            Rp {{ number_format((int) $to->net_amount, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-6 text-center text-slate-400">Tidak ada rincian sub-pesanan tenant.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Alokasi Settlement Ledger (UC-10) --}}
                @if ($allocations->isNotEmpty())
                    @php
                        $totalAllocated = (int) $allocations->sum('amount');
                        $diff = (int) $payment->amount - $totalAllocated;
                    @endphp
                    <div class="space-y-4 rounded-2xl border border-slate-100 bg-white p-6 shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-sm font-bold text-slate-800">
                                Alokasi Settlement Ledger (UC-10)
                            </h3>
                            <span class="rounded-full px-3 py-1 text-[11px] font-bold {{ $diff === 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-red-50 text-red-700 border border-red-200' }}">
                                Total Rp {{ number_format($totalAllocated, 0, ',', '.') }} &middot; Selisih Rp {{ number_format($diff, 0, ',', '.') }}
                            </span>
                        </div>

                        <div class="overflow-x-auto rounded-xl border border-slate-100">
                            <table class="w-full text-left text-xs">
                                <thead>
                                    <tr class="border-b border-slate-100 bg-slate-50/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                        <th class="px-3.5 py-3">Penerima</th>
                                        <th class="px-3.5 py-3 text-right">Subtotal / Basis</th>
                                        <th class="px-3.5 py-3 text-right">Komisi / Pajak / Fee / Ongkir</th>
                                        <th class="px-3.5 py-3 text-right">Alokasi Bersih</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-slate-700">
                                    @foreach ($allocations as $allocation)
                                        <tr class="hover:bg-slate-50/70">
                                            <td class="px-3.5 py-3 font-bold text-slate-900">
                                                @if ($allocation->recipient === 'platform')
                                                    Pengelola Platform
                                                @else
                                                    {{ $allocation->tenant?->name ?? 'Toko #'.$allocation->tenant_id }}
                                                @endif
                                                <span class="block font-mono text-[10px] font-normal text-slate-400">{{ $allocation->recipient_key }}</span>
                                            </td>
                                            <td class="px-3.5 py-3 text-right font-medium">
                                                Rp {{ number_format((int) $allocation->subtotal_amount, 0, ',', '.') }}
                                            </td>
                                            <td class="px-3.5 py-3 text-right text-slate-500">
                                                @if ($allocation->recipient === 'platform')
                                                    Komisi Rp {{ number_format((int) $allocation->commission_amount, 0, ',', '.') }}
                                                    &middot; Pajak Rp {{ number_format((int) $allocation->tax_amount, 0, ',', '.') }}
                                                    &middot; Fee Rp {{ number_format((int) $allocation->service_fee_amount, 0, ',', '.') }}
                                                    @if ((int) $allocation->shipping_amount > 0)
                                                        &middot; Ongkir Rp {{ number_format((int) $allocation->shipping_amount, 0, ',', '.') }}
                                                    @endif
                                                    @if ((int) $allocation->rounding_amount !== 0)
                                                        &middot; Bulat Rp {{ number_format((int) $allocation->rounding_amount, 0, ',', '.') }}
                                                    @endif
                                                @else
                                                    - Rp {{ number_format((int) $allocation->commission_amount, 0, ',', '.') }}
                                                @endif
                                            </td>
                                            <td class="px-3.5 py-3 text-right font-extrabold {{ $allocation->recipient === 'platform' ? 'text-amber-600' : 'text-emerald-600' }}">
                                                Rp {{ number_format((int) $allocation->amount, 0, ',', '.') }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                {{-- Riwayat Payment Attempts --}}
                <div class="space-y-4 rounded-2xl border border-slate-100 bg-white p-6 shadow-sm">
                    <h3 class="text-sm font-bold text-slate-800">
                        Riwayat Percobaan QRIS ({{ $attempts->count() }} Attempt)
                    </h3>

                    <div class="overflow-x-auto rounded-xl border border-slate-100">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-slate-100 bg-slate-50/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                    <th class="px-3.5 py-3">Provider Reference</th>
                                    <th class="px-3.5 py-3 text-center">Status</th>
                                    <th class="px-3.5 py-3">Kedaluwarsa</th>
                                    <th class="px-3.5 py-3">Dibuat</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-slate-700">
                                @forelse ($attempts as $attempt)
                                    <tr class="hover:bg-slate-50/70">
                                        <td class="px-3.5 py-3 font-mono font-semibold text-slate-800">
                                            {{ $attempt->provider_reference }}
                                        </td>
                                        <td class="px-3.5 py-3 text-center">
                                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold text-slate-700">
                                                {{ $attempt->status }}
                                            </span>
                                        </td>
                                        <td class="px-3.5 py-3 text-slate-600">
                                            {{ $attempt->expires_at ? $attempt->expires_at->setTimezone($tz)->format('d/m/Y H:i:s').' WIB' : '-' }}
                                        </td>
                                        <td class="px-3.5 py-3 text-slate-400">
                                            {{ $attempt->created_at?->setTimezone($tz)->format('d/m/Y H:i:s') }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="py-6 text-center text-slate-400">Belum ada percobaan QRIS.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Log Append-Only Payment Events --}}
                <div class="space-y-4 rounded-2xl border border-slate-100 bg-white p-6 shadow-sm">
                    <h3 class="text-sm font-bold text-slate-800">
                        Payment Events (Append-Only Audit &middot; {{ $events->count() }})
                    </h3>

                    @forelse ($events as $event)
                        <div class="space-y-2 rounded-xl border border-slate-200/80 bg-slate-50 p-3.5 text-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-mono font-bold text-slate-800">{{ $event->provider_event_id }}</span>
                                <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">
                                    {{ strtoupper($event->result) }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-400">
                                Diterima: {{ $event->received_at?->setTimezone($tz)->format('d/m/Y H:i:s') }} WIB
                            </p>
                            <pre class="overflow-x-auto rounded-lg border border-slate-200/70 bg-white p-2.5 font-mono text-[11px] text-slate-700">{{ json_encode($event->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">Belum ada event verifikasi pembayaran dari gateway.</p>
                    @endforelse
                </div>
            </div>

            {{-- Kolom Kanan: Preview QRIS & Panel Aksi CRUD --}}
            <div class="space-y-4">
                <div class="space-y-4 rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
                    <h3 class="border-b border-slate-100 pb-3 text-sm font-bold text-slate-800">
                        Kode QRIS &amp; Aksi
                    </h3>

                    @if ($qrSvg && $latestAttempt)
                        <div class="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-4 text-center">
                            <div class="mb-3 flex items-center justify-between text-xs font-bold text-slate-700">
                                <span class="rounded-md bg-emerald-500 px-2 py-0.5 text-[10px] tracking-wider text-white">QRIS</span>
                                <span class="font-mono text-[11px] text-slate-500">NMID {{ $maskedNmid }}</span>
                            </div>
                            <div class="mx-auto w-fit rounded-xl border border-slate-100 bg-white p-3 shadow-2xs [&>svg]:size-48">
                                {!! $qrSvg !!}
                            </div>
                            @if ($latestAttempt->expires_at)
                                <p class="mt-3 text-xs text-slate-500">
                                    Berlaku s/d <strong class="text-slate-800">{{ $latestAttempt->expires_at->setTimezone($tz)->format('H:i:s') }} WIB</strong>
                                </p>
                            @endif
                        </div>
                    @elseif ($payment->isPaid())
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-center text-xs font-bold text-emerald-700">
                            ✅ Tagihan telah lunas dan diverifikasi.
                        </div>
                    @elseif ($isExpired)
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-center text-xs font-semibold text-amber-800">
                            ⏳ Attempt QRIS terakhir kedaluwarsa. Gunakan tombol di bawah untuk membuat QRIS baru.
                        </div>
                    @else
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-center text-xs text-slate-500">
                            Tidak ada QRIS aktif pada pembayaran ini.
                        </div>
                    @endif

                    {{-- Tombol Aksi Update / Sandbox / Cancel --}}
                    <div class="space-y-2.5 pt-1">
                        @if (! $payment->isPaid() && $order?->isAwaitingPayment())
                            @if (! $qrSvg)
                                <form action="{{ route('admin.payments.regenerate', $payment) }}" method="POST">
                                    @csrf
                                    <button type="submit"
                                            class="w-full rounded-xl bg-emerald-500 px-4 py-2.5 text-xs font-bold text-white shadow-sm shadow-emerald-500/20 transition hover:bg-emerald-600">
                                        Buat QRIS Baru
                                    </button>
                                </form>
                            @endif

                            @if ($isSandbox && $qrSvg)
                                <form action="{{ route('admin.payments.simulate-pay', $payment) }}" method="POST"
                                      onsubmit="return confirm('Simulasikan pembayaran sukses (sandbox) untuk {{ $payment->payment_reference }}?');">
                                    @csrf
                                    <button type="submit"
                                            class="w-full rounded-xl bg-emerald-500 px-4 py-2.5 text-xs font-bold text-white shadow-sm shadow-emerald-500/20 transition hover:bg-emerald-600">
                                        Simulasi Bayar (Sandbox)
                                    </button>
                                </form>

                                <form action="{{ route('admin.payments.expire', $payment) }}" method="POST"
                                      onsubmit="return confirm('Tandai QRIS aktif menjadi kedaluwarsa untuk uji alur regenerasi (4a)?');">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            class="w-full rounded-xl border border-amber-200 bg-amber-50 px-4 py-2.5 text-xs font-bold text-amber-700 transition hover:bg-amber-100">
                                        Simulasi Kedaluwarsa (Sandbox)
                                    </button>
                                </form>
                            @endif

                            <form action="{{ route('admin.payments.destroy', $payment) }}" method="POST"
                                  onsubmit="return confirm('Batalkan pembayaran & pesanan ini? Stok produk akan dikembalikan secara atomik.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="w-full rounded-xl border border-red-200 bg-red-50/70 px-4 py-2.5 text-xs font-bold text-red-600 transition hover:bg-red-100">
                                    Batalkan Pembayaran &amp; Pesanan
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.admin>