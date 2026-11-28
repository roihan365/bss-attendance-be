# Manajemen Ketidakhadiran (Izin, Sakit, Cuti) & Alur Persetujuan

Fitur ini menangani pengajuan ketidakhadiran karyawan beserta lampiran bukti (Spatie Media Library) dan **alur persetujuan berjenjang dinamis per jenis izin**, termasuk mekanisme **HR Intercept** dan **Superadmin Direct Bypass**.

---

## 1. Master Jenis Izin & Step Builder (`leave_types` & `leave_type_approval_steps`)

Dikelola oleh **Superadmin** di `/superadmin/leave-types`:
- **Atribut Jenis Izin**: `code`, `name`, `requires_attachment` (wajib upload bukti atau opsional), `is_active`.
- **Rute Approval Dinamis (`leave_type_approval_steps`)**: Superadmin menyusun urutan **Tingkat 1, Tingkat 2, Tingkat 3, dst.** menggunakan *Step Builder*:
  - `direct_supervisor` — **Atasan Langsung (`supervisor_id_1`)**
  - `indirect_supervisor` — **Atasan Tidak Langsung (`supervisor_id_2`)** *(fallback ke `supervisor1->supervisor1` jika `supervisor_id_2` kosong)*
  - `hr` — **Tim HR / HRD** (karyawan dengan jabatan `positions.is_hr = true` atau user role `hr`)
  - `position` — **Jabatan Tertentu** (memprioritaskan karyawan dengan jabatan tsb di divisi yang sama)
  - `employee` — **Karyawan / Pejabat Tertentu**

**Konfigurasi Bawaan Seeder:**
- `IZIN`, `SAKIT` *(wajib lampiran)*, `DINAS` → **1 Tingkat**: `T1: Atasan Langsung`
- `CUTI` → **2 Tingkat**: `T1: Atasan Langsung` → `T2: Tim HR / HRD`

---

## 2. Flow Pengajuan Izin (`store`)
1. Validasi input: `leave_type_id` (aktif), `start_date`, `end_date >= start_date`, `reason`, dan `attachment` (`jpg, jpeg, png, pdf`, maks **5 MB** — wajib jika `requires_attachment = true`).
2. **Cek Bentrok Tanggal (*Overlap*)**: Jika user sudah memiliki pengajuan berstatus `pending` atau `approved` yang rentang tanggalnya bersinggungan dengan `start_date..end_date`, pengajuan ditolak (`HTTP 409` / alert error).
3. Hitung `total_days = start_date->diffInDays(end_date) + 1`.
4. Simpan `LeaveRequest` (`status = 'pending'`, `current_step = 1`) di dalam `DB::transaction()`.
5. Jika ada file `attachment`, simpan ke koleksi `attachment` via **Spatie Media Library** (`singleFile()`).
6. Panggil `LeaveApprovalService::buildApprovalSteps()` untuk membentuk baris `leave_approvals` sesuai urutan langkah jenis izin (dengan deduplikasi approver yang sama berturut-turut dan pengecualian diri sendiri).

---

## 3. Flow Persetujuan, Intersep HR & Superadmin Bypass (`processAction`)

```mermaid
flowchart TD
    A["Aktor Memproses Pengajuan Pending<br/>(Approve / Reject)"] --> B{"Apakah Aktor == Superadmin?"}
    B -->|Ya (Bypass)| C["Langsung Finalisasi Tanpa Tunggu Alur:<br/>• Approve: semua step pending -> approved, request -> approved<br/>• Reject: step aktif -> rejected, sisanya -> skipped, request -> rejected"]

    B -->|Tidak| D{"Pemohon == Aktor?"}
    D -->|Ya| E["Tolak (422): Tidak boleh<br/>approve pengajuan sendiri"]
    D -->|Tidak| F["Ambil Step Aktif (step_level == current_step)"]

    F --> G{"Apakah Aktor == approver_id?<br/>ATAU (Aktor == HR & (step HR atau step supervisor_id_2))?"}
    G -->|Tidak| H["Tolak (422): Tidak berwenang<br/>memproses tahap ini"]
    G -->|Ya| I{"Aksi Approve atau Reject?"}

    I -->|Reject| J["Step Aktif -> rejected<br/>LeaveRequest -> rejected"]
    I -->|Approve| K["Step Aktif -> approved<br/>(Jika intersep HR pada supervisor_id_2, catat prefix audit)"]
    K --> L{"Ada Step Berikutnya?"}
    L -->|Ya| M["Naikkan current_step + 1<br/>(LeaveRequest tetap pending)"]
    L -->|Tidak| N["LeaveRequest -> approved<br/>Catat final_approved_at"]
```

### Penjelasan Aturan Khusus
1. **Superadmin Direct Bypass**:
   - Superadmin dapat menyetujui atau menolak pengajuan izin kapan saja **tanpa harus melalui atau menunggu alur bertingkat** yang telah ditetapkan.
2. **HR Intercept pada `supervisor_id_2`**:
   - Jika suatu jenis izin memiliki tahap `indirect_supervisor` (`supervisor_id_2`), dan pengajuan sudah tiba pada tahap tersebut (`current_step`), **HR dapat mengintersep** proses tersebut (Approve atau Reject) baik melalui Web (`/admin/leave-requests`) maupun Mobile API (`/api/leave/approvals/pending`).
   - Sistem otomatis menambahkan catatan audit `[Diintersep oleh HR: <Nama HR>]`.
3. **Pembatalan oleh Pemohon (`cancel`)**:
   - Pemohon dapat membatalkan pengajuannya sendiri selama `status === 'pending'` (`status` berubah menjadi `cancelled`).

---

## 4. Visibilitas Antrean Persetujuan di Web (`/admin/leave-requests`)
- **Tab 1 — Menunggu Persetujuan Saya**: Menampilkan pengajuan pada `current_step` milik user (untuk HR, otomatis mencakup tahap HR dan tahap `supervisor_id_2` yang dapat diintersep).
- **Tab 2 — Menunggu Tahap Sebelumnya**: Menampilkan pengajuan berjenjang yang melibatkan user/HR pada `step_level > current_step` agar HR dapat memantau sejak awal sebelum masuk ke giliran HR.
- **Tab 3 — Riwayat**: Untuk HR (`isHr()` / `view-all-leaves`), menampilkan pengajuan **lintas semua divisi**; untuk Leader divisi, hanya menampilkan divisinya.
- **Tab 4 — Pengajuan Izin Saya**: Form & riwayat izin pribadi milik Leader/HR tersebut.

---

## 5. Dampak Izin Disetujui ke Absensi & Dashboard
- Pada `GET /api/attendance/today`: `on_leave = true`, `can_checkin = false`, `can_checkout = false`, dan objek `leave` terisi.
- Pada `POST /api/attendance/save`: Absensi ditolak (`422`) karena karyawan sudah memiliki izin yang disetujui pada tanggal tersebut.
- Pada **Dashboard Global & Divisi**: Karyawan dengan izin `approved` hari ini dihitung dalam `totalIzin` dan **tidak** dihitung sebagai `belumHadir` (Alfa).
