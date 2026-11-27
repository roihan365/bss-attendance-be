# Dokumentasi Sistem Absensi BSS (BSS Attendance Backend)

Selamat datang di dokumentasi resmi **BSS Attendance** — sistem manajemen kehadiran karyawan berbasis **Laravel 13**, **Laravel Sanctum**, **Spatie Laravel Permission**, dan **Spatie Media Library** untuk PT Bina Sarana Sukses.

---

## Ringkasan Arsitektur & Teknologi

| Komponen | Teknologi / Versi |
|---|---|
| **Backend Framework** | Laravel Framework 13.x (PHP 8.3) |
| **Mobile API Auth** | Laravel Sanctum (Bearer Token) |
| **Role & Permission** | Spatie Laravel Permission (Dual Guard: `web` & `sanctum`, mendukung **Multi-Role**) |
| **Data Model** | Terpisah antara `users` (login/RBAC), `employees` (profil & hierarki), dan `positions` (jabatan) |
| **File & Media Storage** | Spatie Media Library v11 |
| **Frontend Web UI** | Blade Components, Tailwind CSS v3, Alpine.js, SweetAlert2, Leaflet.js |
| **Asset Bundler** | Vite |

---

## Struktur Dokumentasi

### Dokumentasi Fitur Sistem (`docs/features/`)
1. [Role, Permission, Karyawan & Hierarki Organisasi](features/role-permission-hierarchy.md) — Pemisahan tabel `users` vs `employees` vs `positions`, Multi-Role (`employee`, `leader`, `hr`, `superadmin`), dan pohon hierarki `supervisor_id`.
2. [Lokasi Tempat Kerja & Geofencing](features/work-locations-geofencing.md) — Koordinat kantor/site, penugasan multi-lokasi pada `employees`, mode freelance/fleksibel, validasi Haversine, dan flag *out-of-range* pada sinkronisasi offline.
3. [Manajemen Ketidakhadiran (Izin, Sakit, Cuti)](features/leave-management.md) — Jenis izin dinamis, lampiran bukti via Spatie Media Library, alur persetujuan berjenjang (Atasan Langsung, Tidak Langsung, & HR), serta integrasi absensi & dashboard.
4. [Web Dashboard & Manajemen Data](features/web-dashboard.md) — Layout sidebar responsif, metrik real-time, Pohon Hierarki Organisasi, Master Jabatan, dan modul master data lainnya.

### Dokumentasi REST API Mobile (`docs/api/`)
1. [Panduan Umum API & Autentikasi](api/README.md) — Format respons standar `ApiResponse`, header Bearer Token, dan kode status HTTP.
2. [Auth API](api/auth.md) — Login (mengembalikan `user`, `roles`, `permissions`, dan `employee`), Logout, dan Profil User.
3. [Attendance API](api/attendance.md) — Status absensi hari ini, riwayat absensi, simpan absensi real-time, dan sinkronisasi offline batch.
4. [Leave & Approval API](api/leave.md) — Daftar jenis izin, pengajuan izin + upload bukti, pembatalan, serta endpoint persetujuan bagi atasan/HR.

---

## Instalasi & Setup Environment

```bash
# 1. Install dependencies
composer install
npm install

# 2. Konfigurasi environment
cp .env.example .env
php artisan key:generate

# 3. Jalankan migrasi & seeder awal
php artisan migrate
php artisan db:seed --class=RoleAndPermissionSeeder

# 4. Buat symlink storage untuk lampiran Spatie Media Library
php artisan storage:link

# 5. Build frontend assets
npm run build
```

---

## Akun Uji Coba Bawaan (`RoleAndPermissionSeeder`)

Seluruh akun bawaan menggunakan password: `password`

| Email | NIK | Multi-Role | Jabatan (`Position`) | Divisi | Lokasi Kerja | Atasan 1 / Atasan 2 |
|---|---|---|---|---|---|---|
| `superadmin@bss.com` | `BSS-001` | `superadmin`, `employee` | Direktur (`DIR`) | IT | Bebas (Fleksibel) | - |
| `hr@bss.com` | `BSS-002` | `hr`, `employee` | HRD Officer / Manager (`HRD`, `is_hr=true`) | HRD | `HO-JKT` | `BSS-001` / - |
| `admin.it@bss.com` | `BSS-003` | `leader`, `employee` | Manager (`MGR`) | IT | `HO-JKT` | `BSS-001` / - |
| `admin.opr@bss.com` | `BSS-004` | `leader`, `employee` | Supervisor / Leader (`SPV`) | OPR | `HO-JKT`, `SITE-KLM` | `BSS-001` / - |
| `karyawan.it@bss.com` | `BSS-005` | `employee` | Staff (`STAFF`) | IT | `HO-JKT` | `BSS-003` / `BSS-001` |
| `karyawan.opr@bss.com` | `BSS-006` | `employee` | Staff (`STAFF`) | OPR | `HO-JKT`, `SITE-KLM` | `BSS-004` / `BSS-001` |
