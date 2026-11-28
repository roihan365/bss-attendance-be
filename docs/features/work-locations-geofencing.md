# Lokasi Tempat Kerja & Geofencing

Fitur ini mengatur titik koordinat kantor/site yang diizinkan untuk absensi karyawan, mendukung penugasan multi-lokasi, mode bebas lokasi (freelance/lapangan), serta pelacakan pelanggaran radius pada sinkronisasi offline.

---

## 1. Master Data Lokasi Kerja (`work_locations`)

Dikelola oleh **Superadmin** pada menu **Lokasi Tempat Kerja** (`/superadmin/work-locations`), dilengkapi peta interaktif **Leaflet.js + OpenStreetMap** (klik peta atau geser pin untuk mengisi koordinat, serta pratinjau lingkaran radius).

| Kolom | Keterangan |
|---|---|
| `code` | Kode unik lokasi (contoh: `HO-JKT`, `SITE-KLM`) |
| `name` | Nama lokasi kantor/site |
| `address` | Alamat lengkap |
| `latitude` & `longitude` | Koordinat titik pusat |
| `radius_meters` | Batas jarak maksimum dalam meter (`10` – `10000`, default `100`) |
| `is_active` | Hanya lokasi aktif yang dievaluasi saat absensi |

---

## 2. Aturan Penugasan Lokasi ke Karyawan (`employees`)

Diatur melalui form **Tambah/Edit Karyawan & User** (`/superadmin/users`):
1. **Mode Bebas Lokasi / Freelance (`employees.is_flexible_location = true`)**:
   - Karyawan bebas melakukan absensi dari koordinat mana saja tanpa validasi radius geofence.
   - `work_location_id = null`, `distance_meters = null`, `is_out_of_range = false`.
2. **Mode Lokasi Terikat (`employees.is_flexible_location = false`) + Multi-Lokasi (`employee_work_location`)**:
   - Satu karyawan dapat ditugaskan ke **lebih dari satu lokasi kerja sekaligus** (misal `HO-JKT` dan `SITE-KLM`).
   - Absensi dianggap valid jika jarak koordinat karyawan masuk ke dalam `radius_meters` **minimal salah satu** lokasi aktif yang ditugaskan.
   - *(Fallback)*: Jika karyawan non-fleksibel belum memiliki lokasi kerja aktif yang ditugaskan, sistem tidak memblokir absensi (`allowed = true`, `work_location_id = null`).

---

## 3. Flow Validasi Absensi & Geofencing

```mermaid
flowchart TD
    A["Mobile Kirim Absensi<br/>(Online /save atau Offline /sync-offline)"] --> B{"Cek Izin Approved<br/>di tanggal absen?"}
    B -->|Online & Sedang Izin| C["Tolak (HTTP 422)<br/>Tidak perlu absen"]
    B -->|Tidak Sedang Izin| D{"Cek Idempotensi UUID<br/>& Duplikasi Tipe Harian"}
    D -->|UUID Sudah Ada| E["Kembalikan data lama (Online 200)<br/>atau Skip (Offline)"]
    D -->|Sudah Checkin/Checkout Hari Ini| F["Tolak (HTTP 409) / Skip (Offline)"]
    D -->|Checkout Tanpa Checkin| G["Tolak (HTTP 400)"]
    D -->|Valid| H["GeofenceService::evaluate()"]

    H --> I{"is_flexible_location == true<br/>atau belum ada lokasi?"}
    I -->|Ya| J["Simpan Absensi<br/>is_out_of_range = false"]
    I -->|Tidak| K["Hitung Jarak Haversine ke semua<br/>lokasi aktif milik karyawan"]
    K --> L{"Masuk radius salah satu lokasi?"}
    L -->|Ya| M["Simpan Absensi<br/>work_location_id = lokasi cocok<br/>distance_meters = jarak<br/>is_out_of_range = false"]
    L -->|Tidak (Di Luar Radius)| N{"Online atau Offline Sync?"}
    N -->|Online /save| O["Tolak (HTTP 422)<br/>Kirim jarak aktual & batas radius"]
    N -->|Offline /sync-offline| P["Tetap Simpan Absensi<br/>work_location_id = lokasi terdekat<br/>distance_meters = jarak<br/>is_out_of_range = true"]
```

---

## 4. Informasi untuk Mobile App
Baik `POST /api/auth/login` maupun `GET /api/attendance/today` mengirimkan:
- `is_flexible_location` (`true` / `false`)
- `work_locations` (array berisi `id`, `name`, `code`, `address`, `latitude`, `longitude`, `radius_meters`)

Dengan data ini, mobile app dapat langsung membedakan tampilan UI antara karyawan bebas lokasi dan karyawan yang wajib berada di dalam radius kantor.
