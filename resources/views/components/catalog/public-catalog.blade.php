<?php

use App\Models\ProductCategory;
use App\Modules\Catalog\Services\PublicCatalogQuery;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $type = '';

    #[Url(as: 'category', except: '')]
    public string $categoryId = '';

    #[Url(as: 'min', except: '')]
    public string $minPrice = '';

    #[Url(as: 'max', except: '')]
    public string $maxPrice = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedType(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryId(): void
    {
        $this->resetPage();
    }

    public function updatedMinPrice(): void
    {
        $this->resetPage();
    }

    public function updatedMaxPrice(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'type', 'categoryId', 'minPrice', 'maxPrice']);
        $this->resetPage();
    }

    #[Computed]
    public function products()
    {
        $min = $this->minPrice !== '' && is_numeric($this->minPrice)
            ? max(0, (int) $this->minPrice)
            : null;

        $max = $this->maxPrice !== '' && is_numeric($this->maxPrice)
            ? max(0, (int) $this->maxPrice)
            : null;

        return app(PublicCatalogQuery::class)->browse(
            search: $this->search !== '' ? $this->search : null,
            type: in_array($this->type, ['animal', 'good'], true) ? $this->type : null,
            categoryId: $this->categoryId !== '' && ctype_digit($this->categoryId)
                ? (int) $this->categoryId
                : null,
            minPrice: $min,
            maxPrice: $max,
        );
    }

    #[Computed]
    public function categories()
    {
        return ProductCategory::query()
            ->withoutGlobalScope('tenant')
            ->where('is_active', true)
            ->whereHas('tenant', function (Builder $query): void {
                $query->where('status', 'active');
            })
            ->orderBy('name')
            ->get(['id', 'tenant_id', 'name']);
    }
};
?>

<div class="min-h-screen bg-slate-50/70" style="font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;">
    <!-- Load Google Font: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <section class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <!-- Hero Banner Modern dengan Gambar Gradasi Menyatu -->
        <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-emerald-700 via-emerald-600 to-teal-600 text-white shadow-xl shadow-emerald-600/15">
            <!-- Gambar Ilustrasi di Kanan yang Menyatu dengan Gradasi -->
            <div class="pointer-events-none absolute inset-y-0 right-0 hidden w-1/2 lg:block">
                <img
                    src="{{ asset('auth-pets.png') }}"
                    alt="Hewan Peliharaan PetMarket"
                    class="h-full w-full object-cover object-center opacity-90"
                >
                <!-- Overlay Gradasi agar Gambar Menyatu Halus ke Latar Emerald -->
                <div class="absolute inset-0 bg-gradient-to-r from-emerald-600 via-emerald-600/75 to-transparent"></div>
                <div class="absolute inset-0 bg-gradient-to-t from-emerald-700/40 via-transparent to-emerald-600/20"></div>
            </div>

            <!-- Konten Teks & Search di Sisi Kiri -->
            <div class="relative z-10 px-6 py-10 sm:px-12 lg:max-w-3xl lg:py-14">
                <div class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-3.5 py-1 text-xs font-semibold tracking-wide text-emerald-50 backdrop-blur-xs">
                    <span>🐾</span>
                    <span>Selamat Datang di PetMarket</span>
                </div>

                <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-white sm:text-5xl sm:leading-[1.15]">
                    Semua kebutuhan hewan kesayanganmu
                </h1>

                <p class="mt-4 max-w-xl text-sm leading-relaxed text-emerald-50/95 sm:text-base">
                    Temukan hewan peliharaan sehat, pakan bernutrisi, dan perlengkapan lengkap dari berbagai petshop terpercaya dalam satu tempat.
                </p>

                <!-- Search Bar Modern -->
                <div class="mt-7 max-w-xl">
                    <label for="catalog-search" class="sr-only">Cari produk</label>
                    <div class="relative flex items-center">
                        <span class="pointer-events-none absolute left-4 text-slate-400">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </span>
                        <input
                            id="catalog-search"
                            type="search"
                            wire:model.live.debounce.300ms="search"
                            placeholder="Cari nama produk, ras kucing, anjing, atau perlengkapan..."
                            class="w-full rounded-2xl border-0 bg-white py-4 pl-12 pr-24 text-sm font-medium text-slate-900 shadow-lg shadow-black/10 placeholder:text-slate-400 focus:ring-4 focus:ring-white/30 focus:outline-none"
                        >
                        @if ($search !== '')
                            <button
                                type="button"
                                wire:click="$set('search', '')"
                                class="absolute right-3 rounded-xl bg-slate-100 px-3 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-slate-200"
                            >
                                Hapus
                            </button>
                        @else
                            <span class="pointer-events-none absolute right-3 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white shadow-xs">
                                Cari
                            </span>
                        @endif
                    </div>

                    <!-- Quick Filter Pills -->
                    <div class="mt-4 flex flex-wrap items-center gap-2 text-xs">
                        <span class="font-medium text-emerald-100">Jelajah cepat:</span>
                        <button
                            type="button"
                            wire:click="$set('type', '')"
                            class="rounded-full px-3.5 py-1.5 font-semibold transition {{ $type === '' ? 'bg-white text-emerald-700 shadow-xs' : 'bg-white/15 text-white backdrop-blur-xs hover:bg-white/25' }}"
                        >
                            Semua Produk
                        </button>
                        <button
                            type="button"
                            wire:click="$set('type', 'animal')"
                            class="rounded-full px-3.5 py-1.5 font-semibold transition {{ $type === 'animal' ? 'bg-white text-emerald-700 shadow-xs' : 'bg-white/15 text-white backdrop-blur-xs hover:bg-white/25' }}"
                        >
                            🐶 Hewan Peliharaan
                        </button>
                        <button
                            type="button"
                            wire:click="$set('type', 'good')"
                            class="rounded-full px-3.5 py-1.5 font-semibold transition {{ $type === 'good' ? 'bg-white text-emerald-700 shadow-xs' : 'bg-white/15 text-white backdrop-blur-xs hover:bg-white/25' }}"
                        >
                            🛍️ Pakan & Perlengkapan
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Konten Utama: Sidebar Filter + Grid Produk -->
        <div class="mt-10 grid grid-cols-1 gap-8 lg:grid-cols-[270px_minmax(0,1fr)]">
            <!-- Sidebar Filter -->
            <aside class="h-fit space-y-6 rounded-2xl border border-slate-100 bg-white p-5 shadow-sm lg:sticky lg:top-6">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3.5">
                    <div class="flex items-center gap-2">
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                            </svg>
                        </span>
                        <h2 class="text-base font-bold text-slate-800">Filter Produk</h2>
                    </div>

                    @if ($search !== '' || $type !== '' || $categoryId !== '' || $minPrice !== '' || $maxPrice !== '')
                        <button
                            type="button"
                            wire:click="resetFilters"
                            class="rounded-lg bg-red-50 px-2.5 py-1 text-xs font-bold text-red-600 transition hover:bg-red-100"
                        >
                            Reset
                        </button>
                    @endif
                </div>

                <!-- Jenis Produk -->
                <div>
                    <label for="catalog-type" class="mb-2 block text-xs font-bold uppercase tracking-wider text-slate-500">
                        Jenis Produk
                    </label>
                    <select
                        id="catalog-type"
                        wire:model.live="type"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm font-medium text-slate-800 transition focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                    >
                        <option value="">Semua jenis</option>
                        <option value="animal">Hewan Peliharaan</option>
                        <option value="good">Pakan & Perlengkapan</option>
                    </select>
                </div>

                <!-- Kategori -->
                <div>
                    <label for="catalog-category" class="mb-2 block text-xs font-bold uppercase tracking-wider text-slate-500">
                        Kategori
                    </label>
                    <select
                        id="catalog-category"
                        wire:model.live="categoryId"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm font-medium text-slate-800 transition focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                    >
                        <option value="">Semua kategori</option>
                        @foreach ($this->categories as $category)
                            <option value="{{ $category->id }}">
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-1.5 text-[11px] leading-relaxed text-slate-400">
                        Nama kategori dapat sama pada toko yang berbeda.
                    </p>
                </div>

                <!-- Rentang Harga -->
                <div>
                    <p class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-500">Rentang Harga (Rp)</p>
                    <div class="space-y-2.5">
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-xs font-bold text-slate-400">Rp</span>
                            <label for="catalog-min" class="sr-only">Harga minimum</label>
                            <input
                                id="catalog-min"
                                type="number"
                                min="0"
                                wire:model.live.debounce.400ms="minPrice"
                                placeholder="Harga minimum"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pl-10 pr-3.5 text-sm font-medium text-slate-800 placeholder-slate-400 transition focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                            >
                        </div>

                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-xs font-bold text-slate-400">Rp</span>
                            <label for="catalog-max" class="sr-only">Harga maksimum</label>
                            <input
                                id="catalog-max"
                                type="number"
                                min="0"
                                wire:model.live.debounce.400ms="maxPrice"
                                placeholder="Harga maksimum"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pl-10 pr-3.5 text-sm font-medium text-slate-800 placeholder-slate-400 transition focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                            >
                        </div>
                    </div>
                </div>
            </aside>

            <!-- Area Daftar Produk -->
            <section>
                <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-2xl font-extrabold tracking-tight text-slate-800">Jelajahi Produk</h2>
                        <p class="mt-1 text-xs font-medium text-slate-500">
                            Menampilkan {{ $this->products->total() }} produk pilihan dari toko PetMarket yang aktif
                        </p>
                    </div>

                    <div wire:loading.delay class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3.5 py-1.5 text-xs font-bold text-emerald-700">
                        <span class="h-2 w-2 animate-ping rounded-full bg-emerald-500"></span>
                        <span>Memuat produk...</span>
                    </div>
                </div>

                @if ($this->products->isEmpty())
                    <div class="rounded-3xl border border-dashed border-slate-200 bg-white px-6 py-16 text-center shadow-2xs">
                        <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl">
                            🔍
                        </div>
                        <h3 class="text-base font-bold text-slate-800">Produk tidak ditemukan</h3>
                        <p class="mx-auto mt-1.5 max-w-md text-xs leading-relaxed text-slate-500">
                            Tidak ada produk yang cocok dengan kata kunci atau filter yang dipilih. Coba atur ulang pencarianmu.
                        </p>
                        <button
                            type="button"
                            wire:click="resetFilters"
                            class="mt-5 inline-flex items-center gap-2 rounded-xl bg-emerald-500 px-5 py-2.5 text-xs font-bold text-white shadow-sm shadow-emerald-500/20 transition hover:bg-emerald-600"
                        >
                            Hapus Semua Filter
                        </button>
                    </div>
                @else
                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($this->products as $product)
                            <article
                                wire:key="product-{{ $product->tenant_id }}-{{ $product->id }}"
                                class="group flex flex-col justify-between overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm transition duration-200 hover:-translate-y-1 hover:border-emerald-200 hover:shadow-lg"
                            >
                                <div>
                                    <!-- Gambar Produk + Badge Overlay -->
                                    <div class="relative aspect-[4/3] overflow-hidden bg-slate-100">
                                        @if ($product->photo_path)
                                            <img
                                                src="{{ asset('storage/'.$product->photo_path) }}"
                                                alt="{{ $product->name }}"
                                                loading="lazy"
                                                class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                                            >
                                        @else
                                            <div class="flex h-full flex-col items-center justify-center gap-1.5 text-slate-400">
                                                <span class="text-3xl">{{ $product->type === 'animal' ? '🐾' : '📦' }}</span>
                                                <span class="text-xs font-medium">Foto belum tersedia</span>
                                            </div>
                                        @endif

                                        <!-- Badge Jenis di Kiri Atas -->
                                        <span class="absolute left-3 top-3 rounded-full px-3 py-1 text-[11px] font-bold shadow-xs backdrop-blur-xs {{ $product->type === 'animal' ? 'bg-emerald-500/95 text-white' : 'bg-slate-900/80 text-white' }}">
                                            {{ $product->type === 'animal' ? '🐾 Hewan' : '🛍️ Perlengkapan' }}
                                        </span>

                                        <!-- Badge Stok di Kanan Atas -->
                                        <span class="absolute right-3 top-3 rounded-full bg-white/95 px-2.5 py-1 text-[11px] font-bold text-slate-700 shadow-xs backdrop-blur-xs">
                                            Stok: {{ $product->stock_qty }}
                                        </span>
                                    </div>

                                    <!-- Konten Detail Produk -->
                                    <div class="p-5">
                                        @if ($product->category)
                                            <span class="inline-block rounded-md bg-emerald-50 px-2 py-0.5 text-[11px] font-bold text-emerald-700">
                                                {{ $product->category->name }}
                                            </span>
                                        @endif

                                        <h3 class="mt-2 line-clamp-2 text-base font-bold text-slate-900 group-hover:text-emerald-700">
                                            {{ $product->name }}
                                        </h3>

                                        @if ($product->type === 'animal' && $product->animalDetail)
                                            <p class="mt-1 text-xs font-medium text-slate-500">
                                                Ras: <span class="font-semibold text-slate-700">{{ $product->animalDetail->breed }}</span>
                                            </p>
                                        @endif

                                        <p class="mt-3 text-xl font-extrabold text-emerald-600">
                                            Rp {{ number_format($product->base_price, 0, ',', '.') }}
                                        </p>

                                        <p class="mt-2 line-clamp-2 text-xs leading-relaxed text-slate-500">
                                            {{ \Illuminate\Support\Str::limit($product->description ?? 'Produk berkualitas dari mitra PetMarket.', 90) }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Footer Info Toko & Tombol Aksi -->
                                <div class="border-t border-slate-100 bg-slate-50/50 px-5 py-4">
                                    <div class="flex items-center gap-2.5">
                                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-xs font-extrabold text-emerald-700">
                                            {{ strtoupper(substr($product->tenant->name, 0, 1)) }}
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Dijual oleh</p>
                                            <p class="truncate text-xs font-bold text-slate-800">
                                                {{ $product->tenant->name }}
                                            </p>
                                        </div>
                                    </div>

                                    <a
                                        href="{{ route('customer.home', ['shop' => $product->tenant->slug]) }}"
                                        class="mt-3.5 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-500 px-4 py-2.5 text-xs font-bold text-white shadow-sm shadow-emerald-500/20 transition hover:bg-emerald-600 active:scale-95"
                                    >
                                        <span>Kunjungi Toko</span>
                                        <span>→</span>
                                    </a>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    <div class="mt-8">
                        {{ $this->products->links() }}
                    </div>
                @endif
            </section>
        </div>
    </section>
</div>