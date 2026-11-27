# Role, Permission, Karyawan & Hierarki Organisasi

Sistem memisahkan secara tegas antara **Akun Login & Hak Akses (`users` + Spatie Multi-Role)** dengan **Data Kepegawaian & Struktur Organisasi (`employees` + `positions`)**.

---

## 1. Pemisahan Entitas `users`, `employees`, dan `positions`

| Tabel | Tanggung Jawab | Kolom Utama |
|---|---|---|
| `users` | Autentikasi login & RBAC | `id`, `name`, `email`, `password` |
| `positions` | Master jabatan & level hierarki | `id`, `code`, `name`, `level` (1–10), `is_hr`, `is_active` |
| `employees` | Profil karyawan & pohon organisasi | `id`, `user_id` (unique FK), `employee_code` (NIK), `full_name`, `phone`, `division_id`, `position_id`, `supervisor_id_1` (Atasan Langsung), `supervisor_id_2` (Atasan Tidak Langsung), `is_flexible_location`, `is_active` |

---

## 2. Konsep Multi-Role (Spatie Laravel Permission)

Seluruh pekerja di perusahaan pada dasarnya memiliki role dasar **`employee`** (absen mobile & ajukan izin). Jika ia menjabat sebagai atasan, HR, atau pengelola sistem, maka ia diberikan role tambahan (*multi-role*):

| Kombinasi Role | Akses Web Dashboard | Akses Mobile API | Cakupan Wewenang |
|---|---|---|---|
| `['employee']` | **Diblokir** | Ya | Absensi pribadi & pengajuan izin pribadi |
| `['leader', 'employee']` | Ya (Divisi) | Ya | Absensi pribadi + pantau absensi divisi + approve/reject izin bawahan |
| `['hr', 'employee']` | Ya (Global/HR) | Ya | Absensi pribadi + pantau absensi & izin lintas divisi + verifikasi final HR |
| `['superadmin', 'employee']` | Ya (Penuh) | Ya | Pengaturan penuh sistem, master data, role/permission, sekaligus absen pribadi |

### Mekanisme Proteksi Web Dashboard
- Pemeriksaan akses web dilakukan berbasis **Permission** (`$user->canAccessWebDashboard()`, yaitu `$user->isSuperAdmin() || $user->can('view-dashboard')`), bukan mengecek role `employee`.
- Dengan demikian, user dengan multi-role `['leader', 'employee']` tetap diizinkan masuk ke Web Dashboard karena memiliki permission `view-dashboard`, sedangkan user dengan `['employee']` saja otomatis ditolak dan diarahkan kembali ke `/login`.

---

## 3. Daftar Permission Standar

- `view-dashboard`: Mengakses web dashboard
- `view-all-attendance`: Melihat log absensi seluruh divisi
- `view-division-attendance`: Melihat log absensi khusus divisi sendiri
- `export-attendance`: Ekspor data absensi
- `manage-roles`: Mengelola role secara dinamis
- `manage-permissions`: Menambah/menghapus master permission
- `manage-divisions`: Mengelola master divisi
- `manage-positions`: Mengelola master jabatan & flag `is_hr`
- `manage-users`: Mengelola akun login & profil karyawan
- `manage-work-locations`: Mengelola titik lokasi kerja & radius geofence
- `manage-leave-types`: Mengelola jenis izin & tingkat persetujuan dinamis
- `view-all-leaves`: Melihat seluruh pengajuan izin lintas divisi
- `attendance-mobile`: Melakukan absensi melalui aplikasi mobile
- `submit-leave`: Mengajukan ketidakhadiran (izin/sakit/cuti)
- `approve-leave`: Memproses persetujuan izin bawahan
- `hr-approve-leave`: Verifikasi final persetujuan izin sebagai HR

---

## 4. Struktur Hierarki Organisasi (`supervisor_id_1` & `supervisor_id_2`)

- Relasi atasan-bawahan disimpan pada tabel `employees`:
  - **Atasan Langsung (N+1)**: `supervisor_id_1` (`$employee->supervisor1`)
  - **Atasan Tidak Langsung (N+2)**: `supervisor_id_2` (`$employee->supervisor2`)
- **Visualisasi Pohon Hierarki**: Tersedia pada menu **Hierarki Organisasi** (`/superadmin/hierarchy`) berdasarkan `supervisor_id_1` dengan fitur filter divisi, pencarian instan, dan tombol *expand/collapse*.
