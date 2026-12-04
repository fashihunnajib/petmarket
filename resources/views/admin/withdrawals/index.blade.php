<x-layouts.admin title="Verifikasi & Payout Penarikan Dana">
    <div class="space-y-6">
        <!-- Header Page -->
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-2xl font-extrabold tracking-tight text-slate-800">Verifikasi & Payout Penarikan Dana</h2>
                <p class="mt-1 text-xs font-medium text-slate-500">Tinjau pengajuan pencairan saldo tenant dan pantau status transfer gateway</p>
            </div>
            <div class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-600 shadow-2xs">
                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                <span>Driver: <strong class="uppercase text-slate-800">{{ config('services.payout.driver') }}</strong></span>
            </div>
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

        <!-- 3 Stat Cards -->
        <div class="grid gap-4 sm:grid-cols-3">
            <!-- Antrean & Diproses Bank -->
            <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm transition hover:shadow-md">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Antrean & Diproses Bank</span>
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
                <div class="mt-3 text-3xl font-extrabold text-amber-600">{{ $totalPending }}</div>
                <div class="mt-2 flex items-center gap-1.5 text-xs font-medium text-slate-500">
                    <span class="inline-block h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                    <span>Transaksi Aktif</span>
                </div>
            </div>

            <!-- Nominal Tertahan -->
            <div class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm transition hover:shadow-md">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Nominal Tertahan</span>
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-orange-50 text-orange-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                    </div>
                </div>
                <div class="mt-3 truncate text-2xl font-extrabold text-slate-900 sm:text-3xl">
                    Rp {{ number_format($totalPendingAmount, 0, ',', '.') }}
                </div>
                <div class="mt-2 text-xs font-medium text-orange-600">Menunggu penyelesaian payout</div>
            </div>

            <!-- Total Sudah Ditransfer -->
            <div class="rounded-2xl border border-emerald-500/20 bg-gradient-to-br from-emerald-600 to-teal-700 p-5 text-white shadow-md shadow-emerald-600/15">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-emerald-100">Total Sudah Ditransfer</span>
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15 text-white">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
                <div class="mt-3 truncate text-2xl font-extrabold sm:text-3xl">
                    Rp {{ number_format($totalApproved, 0, ',', '.') }}
                </div>
                <div class="mt-2 text-xs font-medium text-emerald-100/90">Dana berhasil dicairkan ke tenant</div>
            </div>
        </div>

        <!-- Card Tabel Daftar Antrean Pencairan -->
        <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-sm space-y-5">
            <div class="flex flex-col gap-3 border-b border-slate-100 pb-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h3 class="text-base font-bold text-slate-800">
                        Daftar Antrean Pencairan
                        <span class="ml-1 rounded-lg bg-emerald-50 px-2.5 py-0.5 text-xs font-bold text-emerald-700">
                            {{ ucfirst($currentStatus) }}
                        </span>
                    </h3>
                </div>

                <!-- Filter Tabs -->
                <div class="flex flex-wrap items-center gap-1.5">
                    <a href="{{ route('admin.withdrawals.index', ['status' => 'all']) }}"
                       class="rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $currentStatus === 'all' ? 'bg-emerald-500 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        Semua
                    </a>
                    <a href="{{ route('admin.withdrawals.index', ['status' => 'pending']) }}"
                       class="rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $currentStatus === 'pending' ? 'bg-amber-500 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        Pending
                    </a>
                    <a href="{{ route('admin.withdrawals.index', ['status' => 'processing']) }}"
                       class="rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $currentStatus === 'processing' ? 'bg-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        Diproses Bank
                    </a>
                    <a href="{{ route('admin.withdrawals.index', ['status' => 'paid']) }}"
                       class="rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $currentStatus === 'paid' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        Sudah Ditransfer
                    </a>
                    <a href="{{ route('admin.withdrawals.index', ['status' => 'rejected']) }}"
                       class="rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $currentStatus === 'rejected' ? 'bg-red-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        Ditolak
                    </a>
                </div>
            </div>

            <!-- Tabel -->
            <div class="overflow-x-auto rounded-xl border border-slate-100">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="px-4 py-3.5">Tgl Pengajuan</th>
                            <th class="px-4 py-3.5">Nama Toko</th>
                            <th class="px-4 py-3.5">Bank Tujuan</th>
                            <th class="px-4 py-3.5">Nominal</th>
                            <th class="px-4 py-3.5 text-center">Status</th>
                            <th class="px-4 py-3.5 text-center">Aksi / Webhook</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse ($withdrawals as $item)
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <div class="text-xs font-bold text-slate-800">{{ $item->created_at ? $item->created_at->format('d/m/Y') : '-' }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $item->created_at ? $item->created_at->format('H:i') : '' }} WIB</div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="font-bold text-slate-900">{{ $item->tenant?->name ?? 'Toko Tidak Ditemukan' }}</div>
                                    @if($item->tenant?->code)
                                        <span class="font-mono text-[11px] text-slate-400">#{{ $item->tenant->code }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-1.5">
                                        <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-xs font-bold text-slate-800">
                                            {{ $item->bankAccount?->bank_code ?? '-' }}
                                        </span>
                                        <span class="text-xs font-semibold text-slate-600">
                                            •••• {{ $item->bankAccount?->account_last4 ?? '----' }}
                                        </span>
                                    </div>
                                    <div class="mt-0.5 text-[11px] text-slate-400">
                                        a.n {{ $item->bankAccount?->account_holder ?? '-' }}
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap font-extrabold text-slate-900">
                                    Rp {{ number_format($item->amount, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                    @if ($item->status === 'pending')
                                        <span class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-[11px] font-bold text-amber-700">
                                            <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                            Pending
                                        </span>
                                    @elseif ($item->status === 'processing')
                                        <span class="inline-flex items-center gap-1 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[11px] font-bold text-blue-700">
                                            <span class="h-1.5 w-1.5 rounded-full bg-blue-500"></span>
                                            Diproses Bank
                                        </span>
                                    @elseif (in_array($item->status, ['paid', 'approved'], true))
                                        <span class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-700">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                            Sudah Ditransfer
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full border border-red-200 bg-red-50 px-2.5 py-1 text-[11px] font-bold text-red-700">
                                            <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>
                                            Ditolak
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    @if ($item->status === 'pending')
                                        <div class="flex items-center justify-center gap-2">
                                            <form action="{{ route('admin.withdrawals.approve', $item) }}" method="POST" onsubmit="return confirm('Kirim perintah transfer Rp {{ number_format($item->amount, 0, ',', '.') }} ke Payment Gateway?');" class="inline">
                                                @csrf
                                                <button type="submit" class="rounded-lg bg-emerald-500 px-3 py-1.5 text-xs font-bold text-white shadow-2xs transition hover:bg-emerald-600">
                                                    Kirim ke Gateway
                                                </button>
                                            </form>

                                            <form action="{{ route('admin.withdrawals.reject', $item) }}" method="POST" onsubmit="return confirm('Tolak pengajuan pencairan dana ini? Saldo akan dikembalikan ke tenant.');" class="inline">
                                                @csrf
                                                <button type="submit" class="rounded-lg border border-red-200 bg-red-50/70 px-3 py-1.5 text-xs font-bold text-red-600 transition hover:bg-red-100">
                                                    Tolak
                                                </button>
                                            </form>
                                        </div>
                                    @elseif ($item->status === 'processing')
                                        <div class="space-y-1.5">
                                            <span class="block text-[11px] font-semibold text-blue-600">Menunggu Webhook Gateway...</span>
                                            @if (config('services.payout.driver') === 'sandbox')
                                                <div class="flex items-center justify-center gap-1.5">
                                                    <form action="{{ route('admin.withdrawals.webhook-simulate', $item) }}" method="POST" class="inline">
                                                        @csrf
                                                        <input type="hidden" name="outcome" value="COMPLETED">
                                                        <button type="submit" class="rounded-lg bg-emerald-600 px-2.5 py-1 text-[11px] font-bold text-white shadow-2xs transition hover:bg-emerald-700">
                                                            Webhook Sukses
                                                        </button>
                                                    </form>
                                                    <form action="{{ route('admin.withdrawals.webhook-simulate', $item) }}" method="POST" class="inline">
                                                        @csrf
                                                        <input type="hidden" name="outcome" value="FAILED">
                                                        <button type="submit" class="rounded-lg bg-red-600 px-2.5 py-1 text-[11px] font-bold text-white shadow-2xs transition hover:bg-red-700">
                                                            Webhook Gagal
                                                        </button>
                                                    </form>
                                                </div>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-xs font-medium text-slate-400">Selesai Diproses</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center">
                                    <div class="mb-2 text-3xl">💸</div>
                                    <div class="text-sm font-bold text-slate-700">Belum ada data pengajuan penarikan dana</div>
                                    <p class="mt-1 text-xs text-slate-400">Pengajuan pencairan saldo dari tenant akan muncul di sini.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Info Endpoint Webhook Payout -->
            <div class="rounded-xl border border-slate-200/80 bg-slate-50 p-4 space-y-2 text-xs text-slate-700">
                <div class="flex items-center gap-2 font-bold text-slate-800">
                    <span class="flex h-5 w-5 items-center justify-center rounded-md bg-emerald-100 text-[11px] text-emerald-700">⚡</span>
                    <span>Endpoint Webhook Payout ({{ strtoupper((string) config('services.payout.driver')) }} Mode)</span>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-slate-600">
                    <span>URL Callback:</span>
                    <code class="rounded-lg border border-slate-200 bg-white px-2 py-1 font-mono text-[11px] font-semibold text-slate-800">{{ url('/api/webhooks/payout') }}</code>
                    <span>&bull; Header:</span>
                    <code class="rounded-lg border border-slate-200 bg-white px-2 py-1 font-mono text-[11px] font-semibold text-slate-800">X-Callback-Token</code>
                </div>
                <p class="text-[11px] text-slate-500">
                    Saat status <strong>Diproses Bank</strong>, saldo tetap tertahan hingga Payment Gateway mengirim webhook <code class="font-mono font-semibold text-emerald-700">COMPLETED</code> (memotong saldo) atau <code class="font-mono font-semibold text-red-600">FAILED</code> (mengembalikan saldo ke tenant).
                </p>
            </div>

            <div>
                {{ $withdrawals->links() }}
            </div>
        </div>
    </div>
</x-layouts.admin>