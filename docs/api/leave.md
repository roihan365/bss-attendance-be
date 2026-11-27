# Leave & Approval API

Endpoint untuk pengajuan ketidakhadiran (Izin, Sakit, Cuti, Dinas) oleh karyawan/admin serta persetujuan berjenjang oleh atasan melalui aplikasi mobile.

Seluruh endpoint memerlukan header `Authorization: Bearer <token>`.

---

## 1. Daftar Jenis Izin
`GET /api/leave/types`

Mengembalikan daftar `LeaveType` yang berstatus aktif beserta konfigurasi `requires_attachment`, `approval_levels`, dan daftar tahapan `approval_steps` (Tingkat 1, Tingkat 2, dst.).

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
| `end_date` | date | Wajib (`YYYY-MM-DD`), harus >= `start_date` |
| `reason` | string | Wajib, maksimal 1000 karakter |
| `attachment` | file | Opsional (Wajib jika `requires_attachment = true` pada jenis izin). Format: `jpg, jpeg, png, pdf`, maks 5MB |

### Response `201 Created`
```json
{
  "success": true,
  "message": "Pengajuan izin berhasil dikirim dan menunggu persetujuan.",
  "data": {
    "id": 1,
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
        "approver_position": "Kepala Divisi IT",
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

Hanya dapat dilakukan oleh pemohon jika pengajuan masih berstatus `pending`.

---

## 5. Antrean Persetujuan Bawahan (Khusus Atasan / HR / Approver)
`GET /api/leave/approvals/pending`

Mengembalikan daftar pengajuan izin yang saat ini berada pada giliran `current_step` milik user yang sedang login. Untuk **HR**, endpoint ini juga menampilkan tahap HR serta tahap `supervisor_id_2` (`indirect_supervisor`) yang dapat diintersep. Mengembalikan `403` jika user bukan approver.

---

## 6. Proses Persetujuan / Penolakan (Khusus Atasan / Approver)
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

### Response `200 OK`
Mengembalikan objek `LeaveRequest` terbaru dengan `status` dan `current_step` yang telah diperbarui.
