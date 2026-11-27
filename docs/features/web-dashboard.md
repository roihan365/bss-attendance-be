# Web Dashboard & Manajemen Data

Web Dashboard dirancang untuk pengguna yang memiliki izin `view-dashboard` (seperti **Superadmin**, **HR**, dan **Leader / Admin Divisi**) menggunakan Blade Components, Tailwind CSS v3, Alpine.js, dan SweetAlert2.

---

## 1. Layout & Navigasi Responsif
- **Desktop (`lg` ke atas)**: Sidebar tetap di sisi kiri (`resources/views/layouts/sidebar-content.blade.php`) dan header atas sticky.
- **Mobile & Tablet (`< lg`)**: Sidebar berubah menjadi *off-canvas drawer* dengan animasi Alpine.js dan tombol hamburger pada topbar.
- **Multi-Role Badge**: Sidebar menampilkan seluruh role yang dimiliki user serta kode divisi karyawan.
- **Notifikasi & Konfirmasi**: Seluruh pesan sukses, error, validasi, serta konfirmasi hapus/persetujuan menggunakan **SweetAlert2**.

---

## 2. Halaman & Fitur Superadmin (`/superadmin/*`)

| Menu | Route | Deskripsi |
|---|---|---|
| **Dashboard** | `/dashboard` | Live clock, donut chart kehadiran, progress bar per status, ringkasan akordeon per divisi, filter divisi, dan tabel pencarian instan aktivitas absensi hari ini |
| **Data Absensi Global** | `/superadmin/attendance` | Monitoring seluruh log absensi lintas divisi dengan filter tanggal, divisi, dan tipe |
| **Persetujuan Izin & Cuti** | `/superadmin/leave-requests` | Monitoring dan pemrosesan persetujuan izin seluruh divisi beserta pratinjau lampiran |
| **Lokasi Tempat Kerja** | `/superadmin/work-locations` | CRUD lokasi kantor/site dengan peta interaktif Leaflet.js dan pengaturan radius |
| **Jenis Izin & Hierarki** | `/superadmin/leave-types` | Pengaturan jenis izin, wajib lampiran, jumlah level approval, dan persetujuan final HR |
| **Divisi Kantor** | `/superadmin/divisions` | CRUD master divisi perusahaan |
| **Master Jabatan** | `/superadmin/positions` | CRUD jabatan (`positions`), level hierarki, dan penandaan fungsi HR (`is_hr`) |
| **Karyawan & User** | `/superadmin/users` | CRUD akun login (`users`) + profil karyawan (`employees`), penugasan multi-role, divisi, jabatan, atasan langsung, mode freelance, dan multi-lokasi kerja |
| **Hierarki Organisasi** | `/superadmin/hierarchy` | Pohon hierarki interaktif berbasis `employees.supervisor_id` dengan filter divisi, pencarian, dan tombol expand/collapse |
| **Role & Hak Akses** | `/superadmin/roles` | Manajemen role dinamis dan mapping permission |
| **Master Permission** | `/superadmin/permissions` | Manajemen daftar permission sistem |

---

## 3. Halaman & Fitur Leader / Admin Divisi (`/admin/*`)

| Menu | Route | Deskripsi |
|---|---|---|
| **Dashboard Divisi** | `/dashboard` | Ringkasan kehadiran khusus divisi (menghitung seluruh `Employee` aktif di divisi), widget checklist status hadir/izin karyawan (tab Semua/Hadir/Belum), dan pencarian instan |
| **Absensi Divisi Saya** | `/admin/attendance` | Riwayat absensi karyawan di divisi |
| **Izin & Persetujuan** | `/admin/leave-requests` | Terdiri dari 3 tab Alpine.js: **Menunggu Persetujuan Saya**, **Riwayat Divisi**, dan **Pengajuan Izin Saya** (agar Leader/Admin dapat mengajukan izin pribadi ke atasannya) |
