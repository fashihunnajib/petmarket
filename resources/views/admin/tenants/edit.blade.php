<x-layouts.admin title="Edit Data Tenant">
    <div class="mx-auto max-w-3xl space-y-6">
        <!-- Header Page -->
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-2xl font-extrabold tracking-tight text-slate-800">Edit Data Tenant</h2>
                <p class="mt-1 text-xs font-medium text-slate-500">
                    Perbarui informasi toko, titik koordinat lokasi, dan status operasional untuk <span class="font-bold text-emerald-600">{{ $tenant->name }}</span>
                </p>
            </div>
            <a href="{{ route('admin.tenants.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 shadow-2xs transition hover:bg-slate-50 whitespace-nowrap">
                <span>← Kembali</span>
            </a>
        </div>

        <!-- Box Utama Form -->
        <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-sm">
            <form action="{{ route('admin.tenants.update', $tenant) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')

                <!-- Informasi Dasar Toko -->
                <div class="space-y-4">
                    <div class="border-b border-slate-100 pb-3">
                        <h3 class="text-sm font-bold text-slate-800">Informasi Identitas Toko</h3>
                        <p class="text-xs text-slate-400">Nama toko, kode unik, dan tautan URL toko</p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-slate-700">Nama Tenant / Toko</label>
                        <input type="text" id="tenant-name" name="name" value="{{ old('name', $tenant->name) }}" required
                               class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-medium text-slate-800 shadow-2xs transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                        @error('name') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-bold text-slate-700">Kode Tenant</label>
                            <input type="text" name="code" value="{{ old('code', $tenant->code) }}" required
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-mono text-sm font-semibold text-slate-800 shadow-2xs transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                            @error('code') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold text-slate-700">Slug URL</label>
                            <input type="text" id="tenant-slug" name="slug" value="{{ old('slug', $tenant->slug) }}" required
                                   class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-medium text-slate-700 shadow-2xs transition focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                            @error('slug') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <!-- CDN CSS Leaflet -->
                <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

                <!-- Lokasi Peta -->
                <div class="space-y-4 border-t border-slate-100 pt-5">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800">Titik Lokasi Toko di Peta</h3>
                        <p class="text-xs text-slate-400">Geser pin atau klik pada peta untuk menentukan koordinat akurat</p>
                    </div>

                    <!-- Wadah Peta -->
                    <div id="map" class="z-0 h-64 w-full overflow-hidden rounded-xl border border-slate-200 shadow-2xs"></div>

                    <!-- Preview Posisi Koordinat -->
                    <div class="flex items-center gap-2 rounded-xl border border-emerald-100 bg-emerald-50/70 px-3.5 py-2.5 text-xs font-medium text-emerald-900">
                        <span>📍 Posisi Koordinat Terpilih:</span>
                        <span id="coordinate-preview" class="font-mono font-bold text-emerald-700">-8.2192, 114.3692</span>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-bold text-slate-700">Latitude</label>
                            <input type="text" id="latitude" name="latitude" value="{{ old('latitude', $tenant->latitude ?? '-8.2192') }}"
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-mono text-xs font-semibold text-slate-800 shadow-2xs transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                                   placeholder="Contoh: -8.2192">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold text-slate-700">Longitude</label>
                            <input type="text" id="longitude" name="longitude" value="{{ old('longitude', $tenant->longitude ?? '114.3692') }}"
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-mono text-xs font-semibold text-slate-800 shadow-2xs transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                                   placeholder="Contoh: 114.3692">
                        </div>
                    </div>
                </div>

                <!-- Status Tenant -->
                <div class="border-t border-slate-100 pt-5">
                    <label class="mb-1.5 block text-xs font-bold text-slate-700">Status Operasional Tenant</label>
                    <select name="status"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-800 shadow-2xs transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                        <option value="active" {{ old('status', $tenant->status) == 'active' ? 'selected' : '' }}>Active (Toko Aktif & Tampil)</option>
                        <option value="pending" {{ old('status', $tenant->status) == 'pending' ? 'selected' : '' }}>Pending (Menunggu Verifikasi)</option>
                        <option value="suspended" {{ old('status', $tenant->status) == 'suspended' ? 'selected' : '' }}>Suspended (Dinonaktifkan Sementara)</option>
                    </select>
                </div>

                <!-- Tombol Aksi -->
                <div class="flex flex-col-reverse justify-end gap-3 border-t border-slate-100 pt-5 sm:flex-row">
                    <a href="{{ route('admin.tenants.index') }}"
                       class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-xs font-bold text-slate-700 transition hover:bg-slate-50">
                        Batal
                    </a>
                    <button type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-500 px-6 py-2.5 text-xs font-bold text-white shadow-md shadow-emerald-500/20 transition hover:bg-emerald-600 active:scale-95">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- CDN JS Leaflet & Script Sinkronisasi 2 Arah -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const latInput = document.getElementById('latitude');
            const lngInput = document.getElementById('longitude');
            const previewText = document.getElementById('coordinate-preview');

            // Ambil nilai awal
            let defaultLat = parseFloat(latInput.value) || -8.2192;
            let defaultLng = parseFloat(lngInput.value) || 114.3692;

            // Render peta
            const map = L.map('map').setView([defaultLat, defaultLng], 13);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap'
            }).addTo(map);

            // Marker / Pin yang bisa digeser
            const marker = L.marker([defaultLat, defaultLng], { draggable: true }).addTo(map);

            // Fungsi memperbarui tampilan angka dan teks preview
            function updateUI(lat, lng, moveMap = false) {
                const formattedLat = parseFloat(lat).toFixed(6);
                const formattedLng = parseFloat(lng).toFixed(6);

                latInput.value = formattedLat;
                lngInput.value = formattedLng;
                previewText.textContent = `${formattedLat}, ${formattedLng}`;

                if (moveMap) {
                    marker.setLatLng([lat, lng]);
                    map.panTo([lat, lng]);
                }
            }

            // 1. CARA PERTAMA: Geser pin atau klik peta
            marker.on('dragend', function() {
                const pos = marker.getLatLng();
                updateUI(pos.lat, pos.lng);
            });

            map.on('click', function(e) {
                updateUI(e.latlng.lat, e.latlng.lng, true);
            });

            // 2. CARA KEDUA: Ketik manual angka di kolom input
            function handleManualInput() {
                const latVal = parseFloat(latInput.value);
                const lngVal = parseFloat(lngInput.value);

                if (!isNaN(latVal) && !isNaN(lngVal)) {
                    updateUI(latVal, lngVal, true);
                }
            }

            latInput.addEventListener('change', handleManualInput);
            lngInput.addEventListener('change', handleManualInput);

            // Inisialisasi awal
            updateUI(defaultLat, defaultLng);

            // Auto-generate slug saat nama toko diubah
            const nameInput = document.getElementById('tenant-name');
            const slugInput = document.getElementById('tenant-slug');

            if (nameInput && slugInput) {
                nameInput.addEventListener('keyup', function() {
                    slugInput.value = nameInput.value.toLowerCase().trim().replace(/[^\w ]+/g, '').replace(/ +/g, '-');
                });
            }
        });
    </script>
</x-layouts.admin>