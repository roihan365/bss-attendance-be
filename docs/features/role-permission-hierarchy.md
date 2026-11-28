# Role, Permission, Karyawan & Hierarki Organisasi

Sistem memisahkan secara tegas antara **Akun Login & Hak Akses (`users` + Spatie Multi-Role)** dengan **Data Kepegawaian & Struktur Organisasi (`employees` + `positions`)**.

---

## 1. Prinsip Desain & Pemisahan Entitas

| Tabel | Tanggung Jawab | Kolom & Relasi Utama |
|---|---|---|
| `users` | Autentikasi login & RBAC | `id`, `name`, `email`, `password` • Relasi: `hasOne(Employee::class)`, Spatie `roles` & `permissions` (guard `web` & `sanctum`) |
| `positions` | Master jabatan & level | `id`, `code`, `name`, `level` (1–10), `is_hr` (boolean), `is_active` |
| `employees` | Profil karyawan & hierarki | `id`, `user_id` (unique FK), `employee_code` (NIK), `full_name`, `phone`, `division_id`, `position_id`, `supervisor_id_1` (Atasan Langsung), `supervisor_id_2` (Atasan Tidak Langsung), `is_flexible_location`, `is_active` |

**Mengapa dipisah?**
- Di perusahaan, **semua pekerja** (Staff, Supervisor, Manager, HRD, hingga Direktur) adalah **Karyawan** yang memiliki NIK, divisi, jabatan, atasan, lokasi kerja, wajib absen, dan berhak mengajukan izin.
- `users` hanya mengurus kredensial login dan izin akses fitur (*RBAC*), tidak dicampuri atribut organisasi.

---

## 2. Konsep Multi-Role (Spatie Laravel Permission)

Satu akun `User` dapat memiliki **lebih dari satu role sekaligus** (*multi-role*). Role dasar pekerja adalah `employee`, yang dapat dikombinasikan dengan role fungsional (`leader`, `hr`, `superadmin`):

| Kombinasi Role | Akses Web Dashboard | Akses Mobile API | Hak & Perilaku Sistem |
|---|---|---|---|
| `['employee']` | **Diblokir** | Ya | Hanya absen mobile & ajukan izin pribadi |
| `['leader', 'employee']` | Ya (Divisi) | Ya | Absen mobile + ajukan izin ke atasannya + pantau absensi divisi + approve/reject izin bawahan |
| `['hr', 'employee']` | Ya (Lintas Divisi) | Ya | Absen mobile + ajukan izin ke atasannya + pantau absensi & izin semua divisi + verifikasi tahap HR + **intersep tahap `supervisor_id_2`** |
| `['superadmin', 'employee']` | Ya (Penuh) | Ya | Akses penuh konfigurasi sistem, master data, role/permission dinamis, **bypass alur approval**, serta absen pribadi |

---

## 3. Flow Autentikasi Web vs Mobile

```mermaid
flowchart TD
    A["User Submit Login"] --> B{"Login via Web atau Mobile API?"}
    B -->|Web /login| C["AuthenticatedSessionController::store"]
    C --> D{"canAccessWebDashboard()?<br/>(isSuperAdmin || can('view-dashboard'))"}
    D -->|Tidak (mis. hanya role employee)| E["Logout & Invalidate Session<br/>Redirect /login + SweetAlert Error"]
    D -->|Ya (mis. leader+employee, hr+employee, superadmin)| F["Masuk ke /dashboard<br/>(EnsureWebDashboardAccess menjaga setiap route)"]

    B -->|Mobile POST /api/auth/login| G["AuthController::login"]
    G --> H["Validasi Email & Password<br/>Terbitkan Sanctum Bearer Token"]
    H --> I["Return token + user + roles + permissions<br/>+ employee (division, position, supervisor_1, supervisor_2, work_locations)"]
```

### Aturan Proteksi Web (`EnsureWebDashboardAccess`)
- Pengecekan akses web **wajib berbasis Permission** (`$user->canAccessWebDashboard()` → `$user->isSuperAdmin() || $user->can('view-dashboard')`), **bukan** mengecek `hasRole('employee')`.
- Hal ini memastikan akun dengan multi-role `['leader', 'employee']` tetap bisa mengakses Web Dashboard tanpa terblokir oleh role `employee`-nya.

---

## 4. Flow *Dual-Behavior* Leader / Admin Divisi
1. **Sebagai Karyawan**:
   - Login ke aplikasi mobile menggunakan akun yang sama.
   - Melakukan Check-In / Check-Out dan mengajukan Izin/Sakit/Cuti (via Mobile atau tab *Pengajuan Izin Saya* di Web).
   - Pengajuan izin milik Leader otomatis diarahkan ke `supervisor_id_1` miliknya (atau HR/Direktur), **tidak pernah** ke dirinya sendiri.
2. **Sebagai Atasan**:
   - Memantau kehadiran karyawan divisinya di Web Dashboard (`/dashboard` & `/admin/attendance`).
   - Memproses persetujuan izin bawahan melalui Web (`/admin/leave-requests`) maupun Mobile API (`/api/leave/approvals/pending`).

---

## 5. Struktur Hierarki Organisasi & Pohon Hierarki
- **`supervisor_id_1` (Atasan Langsung / N+1)**: Menentukan atasan langsung karyawan dan menjadi induk pada visualisasi **Pohon Hierarki Organisasi** (`/superadmin/hierarchy`).
- **`supervisor_id_2` (Atasan Tidak Langsung / N+2)**: Menentukan atasan tingkat kedua (misal Manager/Direktur) untuk persetujuan berjenjang.
- **Pohon Hierarki (`/superadmin/hierarchy`)**:
  - Menampilkan struktur pohon rekursif berbasis `employees.supervisor_id_1` dengan proteksi *circular reference*.
  - Mendukung filter per divisi, pencarian instan (nama, NIK, jabatan, divisi, role), serta tombol *Bentangkan Semua* / *Ciutkan Semua*.

---

## 6. Daftar Permission Standar

| Permission | Fungsi |
|---|---|
| `view-dashboard` | Mengakses web dashboard |
| `view-all-attendance` | Melihat log absensi seluruh divisi |
| `view-division-attendance` | Melihat log absensi khusus divisi sendiri |
| `export-attendance` | Ekspor data absensi |
| `manage-roles` | Mengelola role secara dinamis |
| `manage-permissions` | Menambah/menghapus master permission |
| `manage-divisions` | Mengelola master divisi |
| `manage-positions` | Mengelola master jabatan & flag `is_hr` |
| `manage-users` | Mengelola akun login & profil karyawan |
| `manage-work-locations` | Mengelola titik lokasi kerja & radius geofence |
| `manage-leave-types` | Mengelola jenis izin & alur persetujuan dinamis |
| `view-all-leaves` | Melihat seluruh pengajuan izin lintas divisi |
| `attendance-mobile` | Melakukan absensi melalui aplikasi mobile |
| `submit-leave` | Mengajukan ketidakhadiran (izin/sakit/cuti) |
| `approve-leave` | Memproses persetujuan izin bawahan |
| `hr-approve-leave` | Verifikasi final & intersep persetujuan izin sebagai HR |
