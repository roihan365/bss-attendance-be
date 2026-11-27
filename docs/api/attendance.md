# Attendance API

Seluruh endpoint di bawah ini memerlukan header `Authorization: Bearer <token>`.

---

## 1. Status Absensi Hari Ini
`GET /api/attendance/today`

Mengambil status Check-In/Check-Out hari ini, status izin (`on_leave`), dan daftar lokasi kerja aktif milik user.

### Response `200 OK`
```json
{
  "success": true,
  "message": "Attendance status fetched",
  "data": {
    "checked_in": true,
    "checked_out": false,
    "on_leave": false,
    "leave": null,
    "can_checkin": false,
    "can_checkout": true,
    "is_flexible_location": false,
    "work_locations": [
      {
        "id": 1,
        "name": "Kantor Pusat BSS",
        "code": "HO-JKT",
        "address": "Jl. Jend. Sudirman Kav. 52-53, Jakarta Selatan",
        "latitude": -6.224694,
        "longitude": 106.807785,
        "radius_meters": 150
      }
    ],
    "checkin": {
      "id": 10,
      "uuid": "550e8400-e29b-41d4-a716-446655440000",
      "user_id": 4,
      "type": "checkin",
      "timestamps": "2026-11-27T08:05:00.000000Z",
      "latitude": -6.224694,
      "longitude": 106.807785,
      "location_name": "Kantor Pusat BSS",
      "work_location_id": 1,
      "distance_meters": 0,
      "is_out_of_range": false,
      "sync_status": true
    },
    "checkout": null
  }
}
```

> Jika karyawan sedang dalam masa izin yang disetujui hari ini, `on_leave` bernilai `true`, `leave` berisi ringkasan izin, dan `can_checkin` / `can_checkout` bernilai `false`.

---

## 2. Riwayat Absensi
`GET /api/attendance/history`

### Query Parameters (Opsional)
| Parameter | Keterangan |
|---|---|
| `start_date` & `end_date` | Filter rentang tanggal (`YYYY-MM-DD`) |
| `month` & `year` | Filter bulan dan tahun |
| `type` | `checkin` atau `checkout` |
| `per_page` / `limit` | Mengaktifkan paginasi (jumlah item per halaman) |

---

## 3. Simpan Absensi Real-Time
`POST /api/attendance/save`

Menyimpan absensi Check-In atau Check-Out secara real-time dengan validasi idempotensi UUID, cek izin aktif, dan validasi geofencing Haversine.

### Request Body
```json
{
  "uuid": "550e8400-e29b-41d4-a716-446655440000",
  "type": "checkin",
  "timestamps": "2026-11-27T08:05:00+08:00",
  "latitude": -6.224694,
  "longitude": 106.807785,
  "location_name": "Kantor Pusat BSS"
}
```

| Field | Tipe | Aturan |
|---|---|---|
| `uuid` | uuid | Opsional (disarankan untuk idempotensi) |
| `type` | string | Wajib: `checkin` atau `checkout` |
| `timestamps` | datetime | Wajib, format tanggal valid |
| `latitude` | numeric | Wajib (`-90` s/d `90`) |
| `longitude` | numeric | Wajib (`-180` s/d `180`) |
| `location_name` | string | Wajib, maksimal 255 karakter |

### Response `201 Created`
Mengembalikan objek `Attendance` beserta relasi `workLocation`.

### Response `422 Unprocessable Entity` (Di Luar Radius)
```json
{
  "success": false,
  "message": "Lokasi Anda berada di luar radius kantor yang diizinkan (1250m dari Kantor Pusat BSS, maksimal 150m).",
  "data": {
    "distance_meters": 1250,
    "allowed_radius_meters": 150,
    "nearest_location": "Kantor Pusat BSS"
  }
}
```

---

## 4. Sinkronisasi Absensi Offline (Batch)
`POST /api/attendance/sync-offline`

Menyinkronkan data absensi yang tersimpan saat perangkat offline. Sistem mengurutkan data secara kronologis dan **tetap menerima** absensi di luar radius dengan menandai `is_out_of_range: true`.

### Request Body
```json
{
  "attendances": [
    {
      "uuid": "550e8400-e29b-41d4-a716-446655440001",
      "type": "checkin",
      "timestamps": "2026-11-26T08:00:00+08:00",
      "latitude": -6.224694,
      "longitude": 106.807785,
      "location_name": "Kantor Pusat BSS"
    }
  ]
}
```

### Response `200 OK`
```json
{
  "success": true,
  "message": "Sinkronisasi berhasil.",
  "data": {
    "total_received": 1,
    "total_saved": 1,
    "total_skipped": 0,
    "data": [...],
    "skipped": []
  }
}
```
