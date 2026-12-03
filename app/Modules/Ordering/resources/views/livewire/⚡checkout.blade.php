<?php

use App\Models\CustomerSession;
use App\Models\Tenant;
use App\Modules\Ordering\Data\CartLine;
use App\Modules\Ordering\Data\CartView;
use App\Modules\Ordering\Data\CheckoutDetails;
use App\Modules\Ordering\Exceptions\CheckoutException;
use App\Modules\Ordering\Services\CartService;
use App\Modules\Ordering\Services\CheckoutService;
use App\Modules\Ordering\Services\ResolveCustomerSession;
use App\Support\Settings\PlatformSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public string $shopSlug = '';
    public string $serviceMode = CheckoutDetails::DELIVERY;
    public string $customerName = '';
    public string $whatsapp = '';
    public string $deliveryAddress = '';
    public bool $editingProfile = false;

    /** @var array<int, string>|null */
    public ?array $selectedLineKeys = null;

    public string $idempotencyKey = '';

    public function mount(string $shopSlug = ''): void
    {
        $this->shopSlug = $shopSlug;
        $this->serviceMode = CheckoutDetails::DELIVERY;

        if (! auth()->check()) {
            session()->flash('auth_notice', 'Silakan masuk terlebih dahulu untuk melanjutkan checkout.');
            $this->redirectRoute('login', ['redirect' => $this->shopSlug !== '' ? '/toko/'.$this->shopSlug : '/']);

            return;
        }

        $this->idempotencyKey = (string) Str::uuid();

        /** @var array<string, mixed>|null $savedProfile */
        $savedProfile = session('checkout_saved_profile');
        if (is_array($savedProfile)) {
            if ($this->customerName === '' && is_string($savedProfile['name'] ?? null)) {
                $this->customerName = $savedProfile['name'];
            }
            if ($this->whatsapp === '' && is_string($savedProfile['whatsapp'] ?? null)) {
                $this->whatsapp = $savedProfile['whatsapp'];
            }
            if ($this->deliveryAddress === '' && is_string($savedProfile['address'] ?? null)) {
                $this->deliveryAddress = $savedProfile['address'];
            }
        }

        $user = auth()->user();
        if ($user !== null) {
            if ($this->customerName === '' && is_string($user->name)) {
                $this->customerName = $user->name;
            }
            if ($this->whatsapp === '' && is_string($user->phone_e164)) {
                $this->whatsapp = $user->phone_e164;
            }
            if ($this->deliveryAddress === '' && is_string($user->address)) {
                $this->deliveryAddress = $user->address;
            }
        }

        $this->editingProfile = $this->customerName === ''
            || $this->whatsapp === ''
            || $this->deliveryAddress === '';

        /** @var array<int, string>|null $keys */
        $keys = session('checkout_line_keys');
        $this->selectedLineKeys = is_array($keys) && $keys !== [] ? $keys : null;

        if ($this->activeLines === []) {
            $this->redirect($this->shopSlug !== '' ? route('customer.home', ['shop' => $this->shopSlug]) : url('/'));
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function profileRules(): array
    {
        return [
            'customerName' => ['required', 'string', 'max:60'],
            'whatsapp' => ['required', 'string', 'regex:/^(\+?62|0)8[\d\s\-]{7,14}$/'],
            'deliveryAddress' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function profileMessages(): array
    {
        return [
            'customerName.required' => 'Nama lengkap wajib diisi.',
            'customerName.max' => 'Nama lengkap maksimal 60 karakter.',
            'whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'whatsapp.regex' => 'Nomor WhatsApp tidak valid (contoh: 0812-3456-7890).',
            'deliveryAddress.required' => 'Alamat pengiriman wajib diisi.',
            'deliveryAddress.max' => 'Alamat pengiriman maksimal 255 karakter.',
        ];
    }

    public function startEditProfile(): void
    {
        $this->editingProfile = true;
    }

    public function saveProfile(): void
    {
        $this->validate($this->profileRules(), $this->profileMessages());

        $this->persistSavedProfile();
        $this->editingProfile = false;
    }

    private function persistSavedProfile(): void
    {
        $name = trim(strip_tags($this->customerName));
        $whatsapp = CheckoutDetails::normalizeWhatsapp($this->whatsapp);
        $address = trim(strip_tags($this->deliveryAddress));

        session([
            'checkout_saved_profile' => [
                'name' => $name,
                'whatsapp' => $whatsapp,
                'address' => $address,
            ],
        ]);

        $user = auth()->user();
        if ($user !== null) {
            $updates = [];
            if ($name !== '') {
                $updates['name'] = $name;
            }
            if ($whatsapp !== '') {
                $updates['phone_e164'] = $whatsapp;
            }
            if ($address !== '') {
                $updates['address'] = $address;
            }
            if ($updates !== []) {
                $user->forceFill($updates)->save();
            }
        }
    }

    private function session(): ?CustomerSession
    {
        return app(ResolveCustomerSession::class)->current(request());
    }

    #[Computed]
    public function cart(): ?CartView
    {
        $session = $this->session();

        return $session ? app(CartService::class)->view($session) : null;
    }

    /** @return list<CartLine> */
    #[Computed]
    public function activeLines(): array
    {
        $lines = $this->cart?->lines ?? [];
        if ($this->selectedLineKeys === null) {
            return $lines;
        }

        return array_values(array_filter(
            $lines,
            fn (CartLine $line): bool => in_array($line->lineKey, $this->selectedLineKeys, true)
        ));
    }

    /** @return array<int, array{tenant_id: int, tenant_name: string, subtotal: int, lines: list<CartLine>}> */
    #[Computed]
    public function groupedLines(): array
    {
        $groups = [];
        foreach ($this->activeLines as $line) {
            if (! isset($groups[$line->tenantId])) {
                $groups[$line->tenantId] = [
                    'tenant_id' => $line->tenantId,
                    'tenant_name' => $line->tenantName ?? 'Toko #'.$line->tenantId,
                    'subtotal' => 0,
                    'lines' => [],
                ];
            }
            $groups[$line->tenantId]['subtotal'] += $line->lineTotal;
            $groups[$line->tenantId]['lines'][] = $line;
        }

        return array_values($groups);
    }

    #[Computed]
    public function subtotalAmount(): int
    {
        return array_sum(array_map(static fn (CartLine $l): int => $l->lineTotal, $this->activeLines));
    }

    #[Computed]
    public function taxAmount(): int
    {
        $settings = app(PlatformSettings::class);
        $tax = 0;
        foreach ($this->groupedLines as $group) {
            $tax += $settings->calculateTax($group['subtotal']);
        }

        return $tax;
    }

    #[Computed]
    public function serviceFeeAmount(): int
    {
        $settings = app(PlatformSettings::class);
        $serviceFee = 0;
        foreach ($this->groupedLines as $group) {
            $serviceFee += $settings->calculateServiceFee($group['subtotal']);
        }

        return $serviceFee;
    }

    #[Computed]
    public function taxRateLabel(): string
    {
        $settings = app(PlatformSettings::class);

        return $settings->formatPercent($settings->taxRatePercent());
    }

    #[Computed]
    public function serviceFeeRateLabel(): string
    {
        $settings = app(PlatformSettings::class);

        return $settings->formatPercent($settings->serviceFeeRatePercent());
    }

    #[Computed]
    public function grandTotalAmount(): int
    {
        return $this->subtotalAmount + $this->taxAmount + $this->serviceFeeAmount;
    }

    /** @return Collection<int, Tenant> */
    #[Computed]
    public function tenants(): Collection
    {
        $ids = collect($this->activeLines)->pluck('tenantId')->unique()->values()->all();

        return Tenant::query()
            ->withoutGlobalScope('tenant')
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->get();
    }

    public function confirm()
    {
        if (! auth()->check()) {
            session()->flash('auth_notice', 'Silakan masuk terlebih dahulu untuk melanjutkan checkout.');

            return $this->redirectRoute('login', ['redirect' => $this->shopSlug !== '' ? '/toko/'.$this->shopSlug : '/']);
        }

        $session = $this->session();
        if ($session === null) {
            return $this->redirect(url('/'));
        }

        $this->validate($this->profileRules(), $this->profileMessages());

        $this->persistSavedProfile();

        $details = new CheckoutDetails(
            CheckoutDetails::DELIVERY,
            trim(strip_tags($this->customerName)),
            CheckoutDetails::normalizeWhatsapp($this->whatsapp),
            trim(strip_tags($this->deliveryAddress)),
        );

        try {
            $result = app(CheckoutService::class)->checkout(
                $session,
                $this->idempotencyKey,
                null,
                $details,
                $this->selectedLineKeys
            );
        } catch (CheckoutException $e) {
            session()->flash('checkout_error', $e->getMessage());

            return $this->redirect($this->shopSlug !== '' ? route('customer.home', ['shop' => $this->shopSlug]) : url('/'));
        }

        session()->forget('checkout_line_keys');

        if ($result->trackingToken !== null) {
            Cookie::queue(cookie(
                name: 'order_tracking',
                value: $result->trackingToken,
                minutes: 240,
                path: '/',
                domain: null,
                secure: request()->isSecure() || app()->isProduction(),
                httpOnly: true,
                raw: false,
                sameSite: 'lax',
            ));
        }

        return $this->redirectRoute('ordering.status');
    }
};
?>

@php($rupiah = fn (int $n) => 'Rp'.number_format($n, 0, ',', '.'))

<div aria-label="Checkout" class="mx-auto max-w-xl overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
    <div class="flex items-center justify-between border-b border-zinc-200 px-6 py-5 dark:border-zinc-800">
        <div>
            <h2 class="text-xl font-extrabold text-zinc-900 dark:text-zinc-100">Checkout</h2>
            <p class="mt-0.5 text-xs text-zinc-500">Lengkapi detail pengiriman pesanan Anda</p>
        </div>
        <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
            {{ collect($this->activeLines)->sum('quantity') }} item · {{ count($this->groupedLines) }} toko
        </span>
    </div>

    @if ($this->activeLines !== [])
        <div class="space-y-6 p-6">
            {{-- Mode Pengiriman --}}
            <section>
                <h3 class="mb-2.5 text-xs font-bold uppercase tracking-wider text-zinc-500">Mode Layanan</h3>
                <div class="rounded-xl border border-emerald-600 bg-emerald-50/70 p-3.5 text-left text-emerald-950 ring-1 ring-emerald-600 dark:border-emerald-500 dark:bg-emerald-950/40 dark:text-emerald-100">
                    <span class="block text-sm font-bold">Kirim ke Alamat</span>
                    <span class="mt-0.5 block text-xs text-zinc-500 dark:text-zinc-400">Antar via kurir</span>
                </div>
            </section>

            {{-- Identitas Ringkas --}}
            <section>
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-zinc-500">Identitas Pemesan</h3>
                    @if (! $editingProfile)
                        <button type="button" wire:click="startEditProfile"
                            class="text-xs font-bold text-emerald-700 hover:text-emerald-800 hover:underline dark:text-emerald-400">
                            Ubah
                        </button>
                    @endif
                </div>

                @if (! $editingProfile)
                    <div class="space-y-1 rounded-xl border border-zinc-200 bg-zinc-50/70 p-3.5 text-sm dark:border-zinc-800 dark:bg-zinc-950/60">
                        <p class="font-bold text-zinc-900 dark:text-zinc-100">{{ $customerName }}</p>
                        <p class="text-xs text-zinc-600 dark:text-zinc-400">{{ $whatsapp }}</p>
                        <p class="pt-1 text-xs text-zinc-700 dark:text-zinc-300">{{ $deliveryAddress }}</p>
                    </div>
                @else
                    <div>
                        <label for="customerName" class="text-xs font-semibold text-zinc-700 dark:text-zinc-300">Nama Lengkap</label>
                        <input id="customerName" type="text" wire:model="customerName" maxlength="60" autocomplete="name" placeholder="Masukkan nama lengkap"
                            class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm font-medium text-zinc-900 placeholder:text-zinc-400 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                        @error('customerName')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="mt-3.5">
                        <label for="whatsapp" class="text-xs font-semibold text-zinc-700 dark:text-zinc-300">
                            Nomor WhatsApp <span class="font-normal text-zinc-400">(untuk notifikasi pesanan)</span>
                        </label>
                        <input id="whatsapp" type="tel" wire:model="whatsapp" inputmode="tel" autocomplete="tel" placeholder="0812-3456-7890"
                            class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm font-medium text-zinc-900 placeholder:text-zinc-400 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                        @error('whatsapp')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="mt-3.5">
                        <label for="deliveryAddress" class="text-xs font-semibold text-zinc-700 dark:text-zinc-300">Alamat Pengiriman</label>
                        <textarea id="deliveryAddress" wire:model="deliveryAddress" rows="2" placeholder="Jalan, nomor rumah, patokan..."
                            class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm font-medium text-zinc-900 placeholder:text-zinc-400 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"></textarea>
                        @error('deliveryAddress')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="mt-3 flex justify-end">
                        <button type="button" wire:click="saveProfile"
                            class="rounded-lg bg-emerald-600 px-3.5 py-1.5 text-xs font-bold text-white transition hover:bg-emerald-700">
                            Simpan
                        </button>
                    </div>
                @endif
            </section>

            {{-- Ringkasan Pembayaran --}}
            <section>
                <h3 class="mb-2.5 text-xs font-bold uppercase tracking-wider text-zinc-500">Ringkasan Pembayaran</h3>
                <dl class="divide-y divide-zinc-200 overflow-hidden rounded-xl border border-zinc-200 bg-zinc-50/70 text-sm dark:divide-zinc-800 dark:border-zinc-800 dark:bg-zinc-950/60">
                    @foreach ($this->groupedLines as $group)
                        <div class="flex justify-between px-4 py-2.5">
                            <dt class="text-zinc-600 dark:text-zinc-400">{{ $group['tenant_name'] }} · {{ collect($group['lines'])->sum('quantity') }} item</dt>
                            <dd class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $rupiah($group['subtotal']) }}</dd>
                        </div>
                    @endforeach
                    <div class="flex justify-between px-4 py-2.5">
                        <dt class="text-zinc-600 dark:text-zinc-400">Pajak ({{ $this->taxRateLabel }})</dt>
                        <dd class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $rupiah($this->taxAmount) }}</dd>
                    </div>
                    <div class="flex justify-between px-4 py-2.5">
                        <dt class="text-zinc-600 dark:text-zinc-400">Biaya layanan ({{ $this->serviceFeeRateLabel }})</dt>
                        <dd class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $rupiah($this->serviceFeeAmount) }}</dd>
                    </div>
                    <div class="flex items-center justify-between bg-white px-4 py-3.5 dark:bg-zinc-900">
                        <dt class="text-base font-extrabold text-zinc-900 dark:text-zinc-100">Total</dt>
                        <dd class="text-lg font-extrabold text-emerald-600 dark:text-emerald-400">{{ $rupiah($this->grandTotalAmount) }}</dd>
                    </div>
                </dl>
                <p class="mt-2.5 text-xs text-zinc-500">
                    Sistem memvalidasi ulang stok &amp; harga saat konfirmasi. Pesanan dibuat atomik — tidak ada pesanan parsial.
                </p>
            </section>
        </div>

        <div class="border-t border-zinc-200 bg-zinc-50/60 p-6 dark:border-zinc-800 dark:bg-zinc-900/60">
            <button type="button" wire:click="confirm" wire:loading.attr="disabled" data-test="confirm-checkout"
                class="min-h-12 w-full rounded-xl bg-emerald-600 px-4 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-zinc-300 disabled:text-zinc-600">
                Buat Pesanan &amp; Bayar via QRIS
            </button>
            <a href="{{ $shopSlug !== '' ? route('customer.home', ['shop' => $shopSlug]) : url('/') }}"
                class="mt-2.5 flex w-full items-center justify-center rounded-xl border border-emerald-600 bg-white px-4 py-2.5 text-xs font-bold text-emerald-700 transition hover:bg-emerald-50 dark:bg-zinc-900 dark:text-emerald-400 dark:hover:bg-zinc-800">
                ← Kembali ke Toko
            </a>
        </div>
    @endif
</div>