# Dokumentasi REST API (Mobile App)

API ini digunakan oleh aplikasi mobile **BSS Attendance** dengan autentikasi **Laravel Sanctum (Bearer Token)**.

- **Base URL**: `https://<domain-anda>/api` (Lokal: `http://localhost:8000/api`)
- **Format Body**: `application/json` (kecuali upload lampiran izin menggunakan `multipart/form-data`)
- **Header Wajib (Endpoint Terproteksi)**:
  ```http
  Accept: application/json
  Authorization: Bearer <token>
  ```

---

## Format Standar Respons (`ApiResponse`)

Seluruh endpoint mengembalikan format JSON yang konsisten:

### Sukses
```json
{
  "success": true,
  "message": "Pesan deskriptif",
  "data": {}
}
```

### Error
```json
{
  "success": false,
  "message": "Pesan error",
  "data": null
}
```

---

## Kode Status HTTP

| Kode | Arti |
|---|---|
| `200` | OK — Permintaan berhasil diproses |
| `201` | Created — Data absensi atau pengajuan izin berhasil dibuat |
| `400` | Bad Request — Contoh: melakukan `checkout` sebelum `checkin` |
| `401` | Unauthorized — Token tidak valid / tidak ada / password salah |
| `403` | Forbidden — Tidak memiliki hak akses (misal bukan approver) |
| `404` | Not Found — Data tidak ditemukan |
| `409` | Conflict — Duplikasi absensi harian atau bentrok tanggal izin |
| `422` | Unprocessable Entity — Validasi input gagal atau di luar radius lokasi kerja |
| `500` | Server Error — Kesalahan internal server |

---

## Daftar Modul API
1. [Auth API](auth.md) — Login, Logout, User Info
2. [Attendance API](attendance.md) — Status Hari Ini, Riwayat, Simpan Real-time, Sync Offline
3. [Leave & Approval API](leave.md) — Jenis Izin, Pengajuan + Lampiran, Pembatalan, Approval Atasan
