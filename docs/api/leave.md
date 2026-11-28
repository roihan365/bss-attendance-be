# Leave & Approval API

Endpoint untuk pengajuan ketidakhadiran (Izin, Sakit, Cuti, Dinas) oleh karyawan/leader/HR serta persetujuan berjenjang melalui aplikasi mobile.

Seluruh endpoint memerlukan header:
```http
Accept: application/json
Authorization: Bearer <token>
```

---

## 1. Daftar Jenis Izin & Alurnya
`GET /api/leave/types`

Mengembalikan daftar `LeaveType` aktif beserta konfigurasi `requires_attachment` dan daftar `approval_steps` (Tingkat 1, Tingkat 2, dst.).

### Response `200 OK`
```json
{
  "success": true,
  "message": "Daftar jenis izin berhasil diambil.",
  "data": [
    {
      "id": 3,
      "name": "Cuti Tahunan",
      "code": "CUTI",
      "requires_attachment": false,
      "approval_levels": 2,
      "requires_hr_approval": true,
      "is_active": true,
      "approval_steps": [
        { "step_level": 1, "approver_type": "direct_supervisor", "position_id": null, "employee_id": null },
        { "step_level": 2, "approver_type": "hr", "position_id": null, "employee_id": null }
      ]
    }
  ]
}
```

---

## 2. Riwayat Pengajuan Izin Saya
`GET /api/leave/requests`

Mengembalikan riwayat pengajuan izin milik user yang login beserta URL lampiran (`attachment_url`) dan status setiap tahap persetujuan (`approvals`).

---

## 3. Ajukan Izin / Sakit / Cuti
`POST /api/leave/requests`

**Content-Type**: `multipart/form-data` (jika mengirim file lampiran) atau `application/json`.

### Request Fields
| Field | Tipe | Aturan |
|---|---|---|
| `leave_type_id` | integer | Wajib, ID jenis izin aktif |
| `start_date` | date | Wajib (`YYYY-MM-DD`) |
| `end_date` | date | Wajib (`YYYY-MM-DD`), harus `>= start_date` |
| `reason` | string | Wajib, maksimal 1000 karakter |
| `attachment` | file | Wajib jika `requires_attachment = true`. Format: `jpg, jpeg, png, pdf`, maks 5MB (disimpan via Spatie Media Library) |

### Aturan Validasi Bisnis
- **Overlap Tanggal (`409 Conflict`)**: Ditolak jika sudah ada pengajuan `pending` atau `approved` yang tanggalnya bertumpuk.
- **Tahapan Otomatis**: Sistem menyusun `approvals` berdasarkan `approval_steps` jenis izin (merujuk ke `supervisor_id_1`, `supervisor_id_2`, `hr`, jabatan, atau karyawan tertentu).

### Response `201 Created`
```json
{
  "success": true,
  "message": "Pengajuan izin berhasil dikirim dan menunggu persetujuan.",
  "data": {
    "id": 1,
    "user": {
      "id": 5,
      "name": "Roy Karyawan IT",
      "email": "karyawan.it@bss.com",
      "position_title": "Staff",
      "division": "Teknologi Informasi & Sistem"
    },
    "leave_type": {
      "id": 2,
      "name": "Sakit",
      "code": "SAKIT"
    },
    "start_date": "2026-11-28",
    "end_date": "2026-11-29",
    "total_days": 2,
    "reason": "Demam tinggi",
    "status": "pending",
    "current_step": 1,
    "attachment_url": "http://localhost/storage/1/surat-dokter.jpg",
    "attachment_name": "surat-dokter.jpg",
    "approvals": [
      {
        "step_level": 1,
        "approver_name": "Admin Divisi IT",
        "approver_position": "Manager",
        "status": "pending",
        "notes": null,
        "acted_at": null
      }
    ]
  }
}
```

---

## 4. Batalkan Pengajuan Izin
`POST /api/leave/requests/{leaveRequest}/cancel`

Hanya dapat dilakukan oleh pemohon jika pengajuan masih berstatus `pending`. Mengembalikan `403` jika bukan milik pemohon, atau `422` jika status bukan `pending`.

---

## 5. Antrean Persetujuan Bawahan (Atasan / HR / Approver)
`GET /api/leave/approvals/pending`

Mengembalikan daftar pengajuan izin yang saat ini berada pada giliran `current_step` milik user yang login.
- **Untuk HR (`isHr()`)**: Otomatis menampilkan pengajuan pada tahap `hr` **serta** tahap `indirect_supervisor` (`supervisor_id_2`) yang dapat diintersep oleh HR.
- Mengembalikan `403` jika user bukan approver.

---

## 6. Proses Persetujuan / Penolakan
`POST /api/leave/approvals/{leaveRequest}/process`

### Request Body
```json
{
  "action": "approve",
  "notes": "Disetujui, harap serahkan tugas ke rekan tim."
}
```

| Field | Tipe | Aturan |
|---|---|---|
| `action` | string | Wajib: `approve` atau `reject` |
| `notes` | string | Opsional, maksimal 500 karakter |

### Aturan Proses
- **Superadmin Bypass**: Jika aktor adalah `superadmin`, pengajuan langsung menjadi `approved` atau `rejected` tanpa menunggu sisa tahap.
- **HR Intercept**: Jika tahap aktif adalah `indirect_supervisor` (`supervisor_id_2`), HR dapat langsung approve/reject dengan catatan audit `[Diintersep oleh HR: ...]`.
- **Anti Self-Approval (`422`)**: Pemohon (non-superadmin) tidak boleh memproses pengajuannya sendiri.

### Response `200 OK`
Mengembalikan objek `LeaveRequest` terbaru dengan `status` dan `current_step` yang telah diperbarui.
