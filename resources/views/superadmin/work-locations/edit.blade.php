<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-xl text-slate-800 leading-tight">
                {{ __('Edit Lokasi: ') }} {{ $workLocation->name }}
            </h2>
            <p class="text-xs text-slate-500 mt-1">Perbarui titik koordinat atau radius geofencing lokasi kerja</p>
        </div>

        <a href="{{ route('superadmin.work-locations.index') }}" class="text-xs font-medium text-slate-500 hover:text-slate-800 transition">
            &larr; Kembali ke Daftar Lokasi
        </a>
    </x-slot>

    @push('styles')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    @endpush

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6" x-data="locationPicker()">
        <x-card title="Edit Lokasi Kerja" description="Sesuaikan informasi dan radius jangkauan absensi">
            <form method="POST" action="{{ route('superadmin.work-locations.update', $workLocation) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="code" class="block text-xs font-semibold text-slate-700 mb-1">Kode Lokasi *</label>
                        <input type="text" name="code" id="code" value="{{ old('code', $workLocation->code) }}" required class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 uppercase" />
                        @error('code') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="name" class="block text-xs font-semibold text-slate-700 mb-1">Nama Lokasi *</label>
                        <input type="text" name="name" id="name" value="{{ old('name', $workLocation->name) }}" required class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500" />
                        @error('name') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="address" class="block text-xs font-semibold text-slate-700 mb-1">Alamat Lengkap</label>
                    <textarea name="address" id="address" rows="2" class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">{{ old('address', $workLocation->address) }}</textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="latitude" class="block text-xs font-semibold text-slate-700 mb-1">Latitude *</label>
                        <input type="number" step="0.00000001" name="latitude" id="latitude" x-model="lat" @input="updateMap()" required class="w-full text-xs font-mono rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500" />
                    </div>
                    <div>
                        <label for="longitude" class="block text-xs font-semibold text-slate-700 mb-1">Longitude *</label>
                        <input type="number" step="0.00000001" name="longitude" id="longitude" x-model="lng" @input="updateMap()" required class="w-full text-xs font-mono rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500" />
                    </div>
                    <div>
                        <label for="radius_meters" class="block text-xs font-semibold text-slate-700 mb-1">Radius (Meter) *</label>
                        <input type="number" min="10" max="10000" name="radius_meters" id="radius_meters" x-model="radius" @input="updateMap()" required class="w-full text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500" />
                    </div>
                </div>

                <div class="flex items-center gap-2 pt-1">
                    <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $workLocation->is_active) ? 'checked' : '' }} class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                    <label for="is_active" class="text-xs font-medium text-slate-700">Lokasi aktif dan dapat digunakan untuk absensi</label>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                    <a href="{{ route('superadmin.work-locations.index') }}" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium rounded-xl transition">Batal</a>
                    <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl shadow-sm transition">Simpan Perubahan</button>
                </div>
            </form>
        </x-card>

        <x-card title="Pratinjau Peta & Radius Geofence" description="Klik di mana saja pada peta atau seret pin untuk mengubah koordinat">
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
            function locationPicker() {
                return {
                    lat: {{ old('latitude', $workLocation->latitude) }},
                    lng: {{ old('longitude', $workLocation->longitude) }},
                    radius: {{ old('radius_meters', $workLocation->radius_meters) }},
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
