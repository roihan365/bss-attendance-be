# Web Dashboard & Manajemen Data

Web Dashboard dirancang untuk pengguna yang memiliki izin `view-dashboard` (**Superadmin**, **HR**, dan **Leader / Admin Divisi**) menggunakan Blade Components, Tailwind CSS v3, Alpine.js, dan SweetAlert2.

---

## 1. Layout, Komponen & Interaktivitas
- **Layout Responsif (`resources/views/layouts/app.blade.php`)**:
  - **Desktop (`lg` ke atas)**: Sidebar tetap di sisi kiri (`sidebar-content.blade.php`) dengan topbar sticky.
  - **Mobile & Tablet (`< lg`)**: Sidebar berubah menjadi *off-canvas drawer* dengan animasi Alpine.js dan backdrop blur.
- **Komponen Reusable (`resources/views/components/`)**:
  - `<x-stat-card>`: Kartu metrik dengan animasi counter angka.
  - `<x-card>`: Kontainer kartu dengan dukungan slot `action`, `footer`, dan mode `collapsible`.
  - `<x-progress-bar>`: Bar progres animasi untuk rasio kehadiran.
  - `<x-badge>`: Label status warna-warni (`success`, `danger`, `warning`, `info`, `primary`, `purple`, `neutral`).
  - `<x-sidebar-link>`: Item navigasi sidebar dengan status aktif.
- **Notifikasi & Konfirmasi**: Seluruh flash message (`success`, `error`, `warning`, `$errors`) serta dialog konfirmasi hapus/approval menggunakan **SweetAlert2**.

---

## 2. Logika Perhitungan Metrik Dashboard (`DashboardController`)
- **Peserta Absensi**: Dihitung dari tabel `employees` yang aktif (`Employee::where('is_active', true)`), baik secara global maupun per divisi.
- **`totalCheckin`**: Jumlah karyawan unik yang sudah `checkin` hari ini.
- **`totalCheckout`**: Jumlah karyawan unik yang sudah `checkout` hari ini.
- **`totalIzin`**: Jumlah karyawan unik yang memiliki pengajuan izin berstatus `approved` pada tanggal hari ini.
- **`belumHadir`**: `max(0, totalKaryawan - totalCheckin - totalIzin)` — karyawan yang sedang izin resmi tidak dianggap Alfa/Belum Hadir.
- **`persenHadir`**: `round((totalCheckin / totalKaryawan) * 100)`.

---

## 3. Daftar Menu & Modul Web

### A. Modul Superadmin (`/superadmin/*`, khusus role `superadmin`)
| Menu | Route | Deskripsi |
|---|---|---|
| **Dashboard** | `/dashboard` | Live clock, donut chart kehadiran, progress bar, ringkasan akordeon per divisi, filter divisi, dan pencarian instan tabel |
| **Data Absensi Global** | `/superadmin/attendance` | Monitoring log absensi lintas divisi (filter tanggal, divisi, tipe, dan pencarian) |
| **Persetujuan Izin & Cuti** | `/superadmin/leave-requests` | Monitoring dan **Superadmin Direct Bypass** (langsung approve/reject tanpa menunggu alur) |
| **Lokasi Tempat Kerja** | `/superadmin/work-locations` | CRUD lokasi kantor/site dengan peta interaktif Leaflet.js dan radius geofence |
| **Jenis Izin & Alur** | `/superadmin/leave-types` | Step Builder dinamis (Tingkat 1, 2, 3...) dan aturan wajib lampiran |
| **Divisi Kantor** | `/superadmin/divisions` | CRUD master divisi perusahaan |
| **Master Jabatan** | `/superadmin/positions` | CRUD jabatan (`positions`), level hierarki, dan penandaan fungsi HR (`is_hr`) |
| **Karyawan & User** | `/superadmin/users` | CRUD akun login (`users`) + profil karyawan (`employees`), multi-role, divisi, jabatan, `supervisor_id_1`, `supervisor_id_2`, mode freelance, dan multi-lokasi |
| **Hierarki Organisasi** | `/superadmin/hierarchy` | Pohon hierarki interaktif berbasis `employees.supervisor_id_1` |
| **Role & Hak Akses** | `/superadmin/roles` | Manajemen role dinamis & mapping permission |
| **Master Permission** | `/superadmin/permissions` | Manajemen daftar permission sistem |

### B. Modul Leader / HR / Admin Divisi (`/admin/*`)
| Menu | Route | Deskripsi |
|---|---|---|
| **Dashboard** | `/dashboard` | HR melihat Dashboard Global (`view-all-attendance`); Leader melihat Dashboard Divisi lengkap dengan widget checklist status hadir/izin karyawan (tab Semua/Hadir/Belum) |
| **Absensi Divisi Saya** | `/admin/attendance` | Riwayat absensi karyawan di divisi |
| **Izin & Persetujuan** | `/admin/leave-requests` | 4 tab interaktif: *Menunggu Persetujuan Saya*, *Menunggu Tahap Sebelumnya*, *Riwayat (Divisi / Lintas Divisi untuk HR)*, dan *Pengajuan Izin Saya* |
