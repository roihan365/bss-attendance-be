# Lokasi Tempat Kerja & Geofencing

Fitur ini mengatur titik koordinat kantor/site yang diizinkan untuk absensi karyawan serta mendukung mode fleksibel bagi karyawan lapangan/freelance.

---

## 1. Master Data Lokasi Kerja (`work_locations`)

Dikelola oleh **Superadmin** pada menu **Lokasi Tempat Kerja** (`/superadmin/work-locations`), dilengkapi peta interaktif **Leaflet.js + OpenStreetMap** untuk menentukan titik pin dan melihat pratinjau lingkaran radius secara visual.

Setiap lokasi memiliki atribut:
- `code`: Kode unik lokasi (contoh: `HO-JKT`, `SITE-KLM`)
- `name`: Nama lokasi
- `address`: Alamat lengkap
- `latitude` & `longitude`: Koordinat titik pusat
- `radius_meters`: Batas jarak maksimum (dalam meter, default `100`, rentang `10`–`10000`)
- `is_active`: Status aktif/nonaktif

---

## 2. Penugasan Lokasi ke Karyawan (`employees`)

Pada halaman manajemen user & karyawan (`/superadmin/users`), Superadmin dapat mengatur aturan lokasi tiap karyawan:

1. **Multi-Lokasi (`employee_work_location`)**:
   - Satu karyawan (`Employee`) dapat ditugaskan ke **lebih dari satu lokasi kerja** sekaligus (misalnya karyawan operasional dapat absen di *Kantor Pusat* maupun *Site Kalimantan*).
   - Saat absen online, sistem menerima absensi apabila koordinat user berada di dalam radius **minimal salah satu** lokasi kerja aktif yang ditugaskan kepadanya.
2. **Mode Bebas Lokasi / Freelance (`employees.is_flexible_location = true`)**:
   - Karyawan dengan flag ini dapat melakukan absensi dari lokasi mana saja tanpa validasi radius geofence.

---

## 3. Logika Evaluasi Geofencing (`GeofenceService`)

Perhitungan jarak menggunakan **Rumus Haversine** (`WorkLocation::distanceTo()`) dalam satuan meter.

| Skenario | Di Dalam Radius | Di Luar Radius | Mode Fleksibel (`is_flexible_location = true`) |
|---|---|---|---|
| **Absensi Online** (`POST /api/attendance/save`) | Diterima (`201`), tercatat `work_location_id` & `distance_meters` | **Ditolak (`422`)** dengan detail jarak aktual & batas radius | Diterima (`201`) tanpa batasan jarak |
| **Sinkronisasi Offline** (`POST /api/attendance/sync-offline`) | Diterima, `is_out_of_range = false` | **Tetap Diterima**, ditandai `is_out_of_range = true` + `distance_meters` | Diterima, `is_out_of_range = false` |
