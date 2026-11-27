# Manajemen Ketidakhadiran (Izin, Sakit, Cuti)

Fitur ini menangani pengajuan ketidakhadiran karyawan beserta lampiran bukti dan **alur persetujuan berjenjang yang dapat dikonfigurasi per tingkat (Step 1, Step 2, Step 3, dst.)**.

---

## 1. Jenis Ketidakhadiran & Rute Approval Per Tingkat (`leave_types` & `leave_type_approval_steps`)

Dikelola oleh **Superadmin** di `/superadmin/leave-types`. Setiap jenis izin memiliki:
- `code` & `name` (bawaan seeder: `IZIN`, `SAKIT`, `CUTI`, `DINAS`)
- `requires_attachment`: Jika `true`, pemohon **wajib** mengunggah file bukti (contoh: surat dokter untuk `SAKIT`).
- `is_active`: Mengaktifkan/menonaktifkan jenis izin.
- **Alur Persetujuan Dinamis (`leave_type_approval_steps`)**: Superadmin menentukan siapa yang menyetujui di **Tingkat 1, Tingkat 2, Tingkat 3, dst.** dengan pilihan:
  - `direct_supervisor` — Atasan Langsung (`N+1`)
  - `indirect_supervisor` — Atasan Tidak Langsung (`N+2`)
  - `hr` — Tim HR (`positions.is_hr = true` atau role `hr`)
  - `position` — Jabatan Tertentu (misal wajib ke *Manager* atau *Direktur*)
  - `employee` — Karyawan / Pejabat Tertentu

**Contoh Konfigurasi Bawaan Seeder:**
- `IZIN`, `SAKIT`, `DINAS` (1 Tingkat): `T1: Atasan Langsung`
- `CUTI` (2 Tingkat): `T1: Atasan Langsung` → `T2: Tim HR / HRD`

---

## 2. Lampiran Bukti dengan Spatie Media Library

- Model `LeaveRequest` mengimplementasikan `Spatie\MediaLibrary\HasMedia` dengan koleksi `attachment` (`singleFile()`).
- Format file yang didukung: `jpg`, `jpeg`, `png`, `pdf` (maksimal **5 MB**).
- URL lampiran otomatis dikembalikan pada API (`attachment_url`) dan dapat dibuka langsung dari tabel persetujuan di Web Dashboard.

---

## 3. Alur Persetujuan Berjenjang (`LeaveApprovalService`)

1. **Pembuatan Tahap Persetujuan (`buildApprovalSteps`)**:
   - Sistem membaca daftar `approvalSteps` milik `LeaveType` secara berurutan (`step_level` 1, 2, 3...) dan me-resolve `user_id` masing-masing approver.
   - Jika salah satu tahap mengarah ke `hr`, user dengan role/jabatan HR otomatis berwenang memproses tahap tersebut.
2. **Visibilitas HR di Web (`/admin/leave-requests`)**:
   - HR (`isHr()` / `view-all-leaves`) dapat melihat:
     - **Menunggu Persetujuan Saya**: pengajuan yang sudah tiba di giliran HR (`current_step`).
     - **Menunggu Tahap Sebelumnya**: pengajuan berjenjang yang sedang berada di tahap atasan sebelum masuk ke HR.
     - **Semua Riwayat Izin**: riwayat pengajuan **lintas semua divisi** (tidak dibatasi ke divisi HRD saja).
3. **Pemrosesan Keputusan, Intersep HR & Superadmin Bypass (`processAction`)**:
   - Dilindungi oleh `DB::transaction` dan `lockForUpdate()`.
   - **Superadmin Bypass**: `superadmin` dapat langsung menyetujui atau menolak pengajuan izin kapan saja **tanpa harus melalui/menunggu alur bertingkat** yang telah ditetapkan.
   - **HR Intercept pada `supervisor_id_2`**: Ketika pengajuan berada pada tahap `indirect_supervisor` (`supervisor_id_2`), **HR** berhak **mengintersep** proses tersebut (approve atau reject) secara langsung baik melalui Web maupun Mobile API.
   - Pemohon (non-superadmin) tidak dapat menyetujui pengajuannya sendiri (`user_id !== actor->id`).
   - Jika tahap saat ini memilih **Approve** dan masih ada tahap berikutnya, `current_step` naik ke tahap selanjutnya (`status` tetap `pending`).
   - Jika tahap terakhir memilih **Approve**, `status` berubah menjadi `approved` dan `final_approved_at` tercatat.
   - Jika salah satu tahap memilih **Reject**, `status` langsung menjadi `rejected` beserta `rejected_reason`.

---

## 4. Dampak Izin yang Disetujui ke Absensi & Dashboard

- Pada `GET /api/attendance/today`, karyawan yang sedang dalam rentang tanggal izin `approved` akan menerima `on_leave: true` dan `can_checkin: false`.
- Pada `POST /api/attendance/save`, sistem menolak absensi dengan pesan bahwa karyawan memiliki izin yang disetujui pada tanggal tersebut.
- Pada **Dashboard Global & Divisi**, karyawan aktif yang sedang izin dihitung terpisah (`totalIzin`) sehingga tidak tercatat sebagai *Belum Hadir / Alfa*.
