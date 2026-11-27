# Auth API

Endpoint untuk autentikasi aplikasi mobile menggunakan Laravel Sanctum.

---

## 1. Login
`POST /api/auth/login`

**Auth**: Public (Tanpa Token)

### Request Body
```json
{
  "email": "karyawan.it@bss.com",
  "password": "password"
}
```

| Field | Tipe | Aturan |
|---|---|---|
| `email` | string | Wajib, format email valid |
| `password` | string | Wajib, minimal 8 karakter |

### Response `200 OK`
```json
{
  "success": true,
  "message": "sukses login",
  "data": {
    "token": "1|laravel_sanctum_token...",
    "user": {
      "id": 5,
      "name": "Roy Karyawan IT",
      "email": "karyawan.it@bss.com",
      "is_approver": false,
      "roles": ["employee"],
      "permissions": ["attendance-mobile", "submit-leave"],
      "employee": {
        "id": 5,
        "employee_code": "BSS-005",
        "full_name": "Roy Karyawan IT",
        "phone": null,
        "is_flexible_location": false,
        "division": {
          "id": 1,
          "name": "Teknologi Informasi & Sistem",
          "code": "IT"
        },
        "position": {
          "id": 5,
          "code": "STAFF",
          "name": "Staff",
          "level": 1,
          "is_hr": false
        },
        "supervisor_1": {
          "id": 3,
          "name": "Admin Divisi IT",
          "position": "Manager"
        },
        "supervisor_2": {
          "id": 1,
          "name": "Super Administrator BSS",
          "position": "Direktur"
        },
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
        ]
      }
    }
  }
}
```

> **Catatan untuk Multi-Role (`leader`, `hr`)**:
> Jika user memiliki role `["leader", "employee"]` atau `["hr", "employee"]`, maka `is_approver` bernilai `true` dan `permissions` mencakup `attendance-mobile`, `submit-leave`, serta `approve-leave` sehingga aplikasi mobile dapat menampilkan fitur absensi sekaligus menu persetujuan bawahan.

---

## 2. Logout
`POST /api/auth/logout`

**Auth**: `Bearer <token>`

Menghapus seluruh personal access token milik user yang sedang login.

### Response `200 OK`
```json
{
  "success": true,
  "message": "Berhasil logout",
  "data": []
}
```

---

## 3. Profil User Saat Ini
`GET /api/user`

**Auth**: `Bearer <token>`

Mengembalikan objek user yang sedang terautentikasi.
