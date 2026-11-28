# Attendance API

Seluruh endpoint di bawah ini memerlukan header:
```http
Accept: application/json
Authorization: Bearer <token>
```

---

## 1. Status Absensi Hari Ini
`GET /api/attendance/today`

Mengambil status Check-In/Check-Out hari ini, status izin (`on_leave`), mode lokasi fleksibel, dan daftar lokasi kerja aktif milik karyawan.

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
      "user_id": 5,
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

> **Perilaku Saat Sedang Izin (`on_leave: true`)**:
> Jika karyawan memiliki izin berstatus `approved` pada tanggal hari ini, maka `on_leave` bernilai `true`, `can_checkin` & `can_checkout` bernilai `false`, dan field `leave` berisi ringkasan izin (`id`, `type`, `code`, `start_date`, `end_date`, `reason`).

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

Menyimpan absensi Check-In atau Check-Out secara real-time dengan urutan validasi:
1. Validasi payload (`type`, `timestamps`, `latitude`, `longitude`, `location_name`, opsional `uuid`).
2. Cek apakah karyawan sedang dalam masa izin `approved` pada tanggal tersebut → jika ya, ditolak (`422`).
3. Evaluasi geofencing (`GeofenceService`):
   - Jika `is_flexible_location = true`: diizinkan di mana saja.
   - Jika `is_flexible_location = false`: wajib berada dalam `radius_meters` salah satu `work_locations` yang ditugaskan. Jika di luar semua radius, ditolak (`422`).
4. Cek idempotensi `uuid` (jika sudah pernah tersimpan, kembalikan `200` dengan data yang sama).
5. Cek duplikasi tipe (`checkin`/`checkout` hanya 1x per tanggal → `409 Conflict`).
6. Jika `checkout`, pastikan sudah `checkin` pada tanggal tersebut (`400 Bad Request`).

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

Menyinkronkan data absensi yang tersimpan saat perangkat offline dalam satu `DB::transaction`:
- Data otomatis diurutkan secara kronologis berdasarkan `timestamps` (`checkin` diproses sebelum `checkout`).
- Duplikasi `uuid` atau duplikasi tipe absen di tanggal yang sama akan dimasukkan ke array `skipped` (tidak menggagalkan batch).
- **Aturan Geofencing Offline**: Absensi di luar radius **tetap diterima dan disimpan**, dengan menandai `is_out_of_range: true`, `distance_meters`, serta `work_location_id` lokasi terdekat.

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
