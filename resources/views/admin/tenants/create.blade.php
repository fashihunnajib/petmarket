<x-layouts.admin title="Tambah Tenant Baru">
    <div class="mx-auto max-w-3xl space-y-6">
        <!-- Header Page -->
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-2xl font-extrabold tracking-tight text-slate-800">Tambah Tenant Baru</h2>
                <p class="mt-1 text-xs font-medium text-slate-500">Daftarkan toko/tenant baru beserta akun pemiliknya ke sistem PetMarket</p>
            </div>
            <a href="{{ route('admin.tenants.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 shadow-2xs transition hover:bg-slate-50 whitespace-nowrap">
                <span>← Kembali</span>
            </a>
        </div>

        <!-- Box Utama Form -->
        <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-sm">
            <form action="{{ route('admin.tenants.store') }}" method="POST" class="space-y-6">
                @csrf

                <!-- Bagian 1: Identitas Toko -->
                <div class="space-y-4">
                    <div class="border-b border-slate-100 pb-3">
                        <h3 class="text-sm font-bold text-slate-800">1. Identitas Toko / Tenant</h3>
                        <p class="text-xs text-slate-400">Nama toko, kode unik, dan URL toko</p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-slate-700">Nama Tenant / Toko</label>
                        <input type="text" id="tenant-name" name="name" value="{{ old('name') }}" required
                               class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-medium text-slate-800 shadow-2xs transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                               placeholder="Contoh: Petshop Sejahtera">
                        @error('name')
                            <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-bold text-slate-700">Kode Tenant</label>
                            <input type="text" name="code" value="{{ old('code') }}" required
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-mono text-sm font-semibold text-slate-800 shadow-2xs transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                                   placeholder="PST01">
                            @error('code')
                                <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold text-slate-700">Slug URL</label>
                            <input type="text" id="tenant-slug" name="slug" value="{{ old('slug') }}" required
                                   class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-medium text-slate-700 shadow-2xs transition focus:border-emerald-500 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                                   placeholder="petshop-sejahtera">
                            @error('slug')
                                <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- CDN CSS Leaflet -->
                <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

                <!-- Bagian 2: Lokasi Toko -->
                <div class="space-y-4 border-t border-slate-100 pt-5">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800">2. Pilih Lokasi Toko di Peta</h3>
                        <p class="text-xs text-slate-400">Geser pin atau klik area peta untuk menentukan titik koordinat pengiriman</p>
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

                <!-- Bagian 3: Akun Login Pemilik Toko (Tenant) -->
                <div class="space-y-4 border-t border-slate-100 pt-5">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800">3. Akun Login Pemilik Toko (Tenant)</h3>
                        <p class="text-xs text-slate-400">Email & password ini dipakai pemilik toko untuk login ke dashboard tokonya.</p>
                    </div>

                    <div class="flex flex-wrap gap-3">
                        <label class="inline-flex cursor-pointer items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-2.5 text-xs font-semibold text-slate-800 transition hover:bg-slate-100">
                            <input type="radio" name="owner_mode" value="new" {{ old('owner_mode', 'new') === 'new' ? 'checked' : '' }}
                                   onchange="toggleOwnerMode(this.value)" class="text-emerald-600 focus:ring-emerald-500">
                            <span>Buat Akun Baru Sekaligus</span>
                        </label>
                        <label class="inline-flex cursor-pointer items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-2.5 text-xs font-semibold text-slate-800 transition hover:bg-slate-100">
                            <input type="radio" name="owner_mode" value="existing" {{ old('owner_mode') === 'existing' ? 'checked' : '' }}
                                   onchange="toggleOwnerMode(this.value)" class="text-emerald-600 focus:ring-emerald-500">
                            <span>Pilih dari User Terdaftar</span>
                        </label>
                    </div>

                    <!-- Mode 1: Buat Akun Pemilik Baru -->
                    <div id="owner-new-fields" class="grid grid-cols-1 gap-4 rounded-xl border border-emerald-100 bg-emerald-50/40 p-4 md:grid-cols-3 {{ old('owner_mode', 'new') === 'new' ? '' : 'hidden' }}">
                        <div>
                            <label class="mb-1.5 block text-xs font-bold text-slate-700">Nama Pemilik *</label>
                            <input type="text" name="owner_name" value="{{ old('owner_name') }}"
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-800 shadow-2xs transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                                   placeholder="Contoh: Budi Santoso">
                            @error('owner_name')
                                <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold text-slate-700">Email Login *</label>
                            <input type="email" name="owner_email" value="{{ old('owner_email') }}"
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-800 shadow-2xs transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                                   placeholder="toko@petmarket.test">
                            @error('owner_email')
                                <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold text-slate-700">Password Login *</label>
                            <input type="text" name="owner_password" value="{{ old('owner_password', 'password') }}"
                                   class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 font-mono text-xs font-medium text-slate-800 shadow-2xs transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                                   placeholder="Minimal 6 karakter">
                            @error('owner_password')
                                <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <!-- Mode 2: Pilih User Terdaftar -->
                    <div id="owner-existing-fields" class="rounded-xl border border-emerald-100 bg-emerald-50/40 p-4 {{ old('owner_mode') === 'existing' ? '' : 'hidden' }}">
                        <label class="mb-1.5 block text-xs font-bold text-slate-700">Pilih Akun User *</label>
                        <select name="user_id" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 shadow-2xs transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                            <option value="">-- Pilih Akun User --</option>
                            @foreach($users as $user)
                                <option value="{{ $user->id }}" {{ old('user_id') == $user->id ? 'selected' : '' }}>
                                    {{ $user->name }} ({{ $user->email }})
                                </option>
                            @endforeach
                        </select>
                        @error('user_id')
                            <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Status Awal -->
                <div class="border-t border-slate-100 pt-5">
                    <label class="mb-1.5 block text-xs font-bold text-slate-700">Status Awal Tenant</label>
                    <select name="status" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-800 shadow-2xs transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                        <option value="active" {{ old('status') === 'active' ? 'selected' : '' }}>Active (Langsung Aktif)</option>
                        <option value="pending" {{ old('status') === 'pending' ? 'selected' : '' }}>Pending (Menunggu Verifikasi)</option>
                        <option value="suspended" {{ old('status') === 'suspended' ? 'selected' : '' }}>Suspended (Ditangguhkan)</option>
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
                        <span>Simpan Tenant</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- CDN JS Leaflet & Script Sinkronisasi 2 Arah -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        function toggleOwnerMode(mode) {
            document.getElementById('owner-new-fields').classList.toggle('hidden', mode !== 'new');
            document.getElementById('owner-existing-fields').classList.toggle('hidden', mode !== 'existing');
        }

        document.addEventListener('DOMContentLoaded', function() {
            // 1. Sinkronisasi Peta & Koordinat
            const latInput = document.getElementById('latitude');
            const lngInput = document.getElementById('longitude');
            const previewText = document.getElementById('coordinate-preview');

            let defaultLat = parseFloat(latInput.value) || -8.2192;
            let defaultLng = parseFloat(lngInput.value) || 114.3692;

            const map = L.map('map').setView([defaultLat, defaultLng], 13);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap'
            }).addTo(map);

            const marker = L.marker([defaultLat, defaultLng], { draggable: true }).addTo(map);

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

            marker.on('dragend', function() {
                const pos = marker.getLatLng();
                updateUI(pos.lat, pos.lng);
            });

            map.on('click', function(e) {
                updateUI(e.latlng.lat, e.latlng.lng, true);
            });

            function handleManualInput() {
                const latVal = parseFloat(latInput.value);
                const lngVal = parseFloat(lngInput.value);

                if (!isNaN(latVal) && !isNaN(lngVal)) {
                    updateUI(latVal, lngVal, true);
                }
            }

            latInput.addEventListener('change', handleManualInput);
            lngInput.addEventListener('change', handleManualInput);

            updateUI(defaultLat, defaultLng);

            // 2. Auto-Slug Otomatis dari Nama Tenant
            const nameInput = document.getElementById('tenant-name');
            const slugInput = document.getElementById('tenant-slug');

            if (nameInput && slugInput) {
                nameInput.addEventListener('keyup', function() {
                    slugInput.value = nameInput.value
                        .toLowerCase()
                        .trim()
                        .replace(/[^\w ]+/g, '')
                        .replace(/ +/g, '-');
                });
            }
        });
    </script>
</x-layouts.admin>