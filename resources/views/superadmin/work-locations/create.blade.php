<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-xl text-slate-800 leading-tight">
                {{ __('Tambah Lokasi Tempat Kerja') }}
            </h2>
            <p class="text-xs text-slate-500 mt-1">Klik pada peta atau masukkan koordinat untuk menentukan titik dan radius absensi</p>
        </div>

        <a href="{{ route('superadmin.work-locations.index') }}" class="text-xs font-medium text-slate-500 hover:text-slate-800 transition">
            &larr; Kembali ke Daftar Lokasi
        </a>
    </x-slot>

    @push('styles')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    @endpush

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6" x-data="locationPicker(-6.224694, 106.807785, 150)">
        <x-card title="Form Lokasi Kerja" description="Lengkapi detail kantor atau site operasional">
            <form method="POST" action="{{ route('superadmin.work-locations.store') }}" class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="code" class="block text-xs font-semibold text-slate-700 mb-1">Kode Lokasi *</label>
                        <input type="text" name="code" id="code" value="{{ old('code') }}" placeholder="Contoh: HO-JKT" required class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 uppercase" />
                        @error('code') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="name" class="block text-xs font-semibold text-slate-700 mb-1">Nama Lokasi *</label>
                        <input type="text" name="name" id="name" value="{{ old('name') }}" placeholder="Contoh: Kantor Pusat BSS" required class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500" />
                        @error('name') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="address" class="block text-xs font-semibold text-slate-700 mb-1">Alamat Lengkap</label>
                    <textarea name="address" id="address" rows="2" placeholder="Alamat kantor atau lokasi proyek..." class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">{{ old('address') }}</textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="latitude" class="block text-xs font-semibold text-slate-700 mb-1">Latitude *</label>
                        <input type="number" step="0.00000001" name="latitude" id="latitude" x-model="lat" @input="updateMap()" required class="w-full text-xs font-mono rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500" />
                        @error('latitude') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="longitude" class="block text-xs font-semibold text-slate-700 mb-1">Longitude *</label>
                        <input type="number" step="0.00000001" name="longitude" id="longitude" x-model="lng" @input="updateMap()" required class="w-full text-xs font-mono rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500" />
                        @error('longitude') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="radius_meters" class="block text-xs font-semibold text-slate-700 mb-1">Radius (Meter) *</label>
                        <input type="number" min="10" max="10000" name="radius_meters" id="radius_meters" x-model="radius" @input="updateMap()" required class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500" />
                        @error('radius_meters') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex items-center gap-2 pt-1">
                    <input type="checkbox" name="is_active" id="is_active" value="1" checked class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                    <label for="is_active" class="text-xs font-medium text-slate-700">Lokasi aktif dan dapat digunakan untuk absensi</label>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                    <a href="{{ route('superadmin.work-locations.index') }}" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium rounded-xl transition">Batal</a>
                    <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl shadow-sm transition">Simpan Lokasi</button>
                </div>
            </form>
        </x-card>

        <x-card title="Pratinjau Peta & Radius Geofence" description="Klik di mana saja pada peta untuk memindahkan pin koordinat">
            <div id="map" class="w-full h-80 rounded-xl border border-slate-200 z-10"></div>
            <div class="mt-3 flex items-center justify-between text-[11px] text-slate-500">
                <span>Radius jangkauan: <strong class="text-indigo-600" x-text="radius + ' meter'"></strong></span>
                <button type="button" @click="useCurrentLocation()" class="text-indigo-600 hover:text-indigo-800 font-semibold">
                    Gunakan Lokasi Saya Saat Ini
                </button>
            </div>
        </x-card>
    </div>

    @push('scripts')
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
        <script>
            function locationPicker(initialLat, initialLng, initialRadius) {
                return {
                    lat: {{ old('latitude', '-6.224694') }},
                    lng: {{ old('longitude', '106.807785') }},
                    radius: {{ old('radius_meters', '150') }},
                    map: null,
                    marker: null,
                    circle: null,
                    init() {
                        this.map = L.map('map').setView([this.lat, this.lng], 16);
                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            attribution: '&copy; OpenStreetMap'
                        }).addTo(this.map);

                        this.marker = L.marker([this.lat, this.lng], { draggable: true }).addTo(this.map);
                        this.circle = L.circle([this.lat, this.lng], {
                            color: '#4f46e5',
                            fillColor: '#6366f1',
                            fillOpacity: 0.2,
                            radius: Number(this.radius)
                        }).addTo(this.map);

                        this.map.on('click', (e) => {
                            this.lat = e.latlng.lat.toFixed(6);
                            this.lng = e.latlng.lng.toFixed(6);
                            this.updateMap();
                        });

                        this.marker.on('dragend', (e) => {
                            const pos = e.target.getLatLng();
                            this.lat = pos.lat.toFixed(6);
                            this.lng = pos.lng.toFixed(6);
                            this.updateMap();
                        });
                    },
                    updateMap() {
                        const latNum = parseFloat(this.lat) || 0;
                        const lngNum = parseFloat(this.lng) || 0;
                        const radNum = parseInt(this.radius) || 100;
                        this.marker.setLatLng([latNum, lngNum]);
                        this.circle.setLatLng([latNum, lngNum]);
                        this.circle.setRadius(radNum);
                        this.map.panTo([latNum, lngNum]);
                    },
                    useCurrentLocation() {
                        if (navigator.geolocation) {
                            navigator.geolocation.getCurrentPosition((pos) => {
                                this.lat = pos.coords.latitude.toFixed(6);
                                this.lng = pos.coords.longitude.toFixed(6);
                                this.updateMap();
                            });
                        }
                    }
                }
            }
        </script>
    @endpush
</x-app-layout>
