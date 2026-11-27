<?php

namespace Database\Seeders;

use App\Models\Division;
use App\Models\Employee;
use App\Models\LeaveType;
use App\Models\LeaveTypeApprovalStep;
use App\Models\Position;
use App\Models\User;
use App\Models\WorkLocation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Buat Daftar Permissions
        $permissions = [
            'view-dashboard' => 'Melihat dashboard web',
            'view-all-attendance' => 'Melihat absensi semua divisi',
            'view-division-attendance' => 'Melihat absensi divisi sendiri',
            'export-attendance' => 'Ekspor data absensi ke Excel/CSV',
            'manage-roles' => 'Mengelola role dan hak akses',
            'manage-permissions' => 'Mengelola permission',
            'manage-divisions' => 'Mengelola master data divisi',
            'manage-positions' => 'Mengelola master jabatan & level organisasi',
            'manage-users' => 'Mengelola akun login & profil karyawan',
            'manage-work-locations' => 'Mengelola master lokasi tempat kerja',
            'manage-leave-types' => 'Mengelola jenis izin & hierarki persetujuan',
            'view-all-leaves' => 'Melihat semua pengajuan izin lintas divisi',
            'attendance-mobile' => 'Melakukan absensi via aplikasi mobile',
            'submit-leave' => 'Mengajukan izin, sakit, atau cuti',
            'approve-leave' => 'Menyetujui atau menolak pengajuan izin bawahan',
            'hr-approve-leave' => 'Verifikasi final persetujuan izin sebagai HR',
        ];

        foreach ($permissions as $permissionName => $description) {
            Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'web']);
            Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'sanctum']);
        }

        // 2. Buat Roles (mendukung Multi-Role: misal ['employee', 'leader'] atau ['employee', 'hr'])
        $superadminWeb = Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
        $superadminSanctum = Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'sanctum']);

        $hrWeb = Role::firstOrCreate(['name' => 'hr', 'guard_name' => 'web']);
        $hrSanctum = Role::firstOrCreate(['name' => 'hr', 'guard_name' => 'sanctum']);

        $leaderWeb = Role::firstOrCreate(['name' => 'leader', 'guard_name' => 'web']);
        $leaderSanctum = Role::firstOrCreate(['name' => 'leader', 'guard_name' => 'sanctum']);

        $adminWeb = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $adminSanctum = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'sanctum']);

        $employeeWeb = Role::firstOrCreate(['name' => 'employee', 'guard_name' => 'web']);
        $employeeSanctum = Role::firstOrCreate(['name' => 'employee', 'guard_name' => 'sanctum']);

        // 3. Assign Permissions ke Roles
        $superadminWeb->syncPermissions(Permission::where('guard_name', 'web')->get());
        $superadminSanctum->syncPermissions(Permission::where('guard_name', 'sanctum')->get());

        $hrPermissions = [
            'view-dashboard',
            'view-all-attendance',
            'view-all-leaves',
            'export-attendance',
            'approve-leave',
            'hr-approve-leave',
        ];
        $hrWeb->syncPermissions($hrPermissions);
        $hrSanctum->syncPermissions($hrPermissions);

        $leaderPermissions = [
            'view-dashboard',
            'view-division-attendance',
            'export-attendance',
            'approve-leave',
        ];
        $leaderWeb->syncPermissions($leaderPermissions);
        $leaderSanctum->syncPermissions($leaderPermissions);
        $adminWeb->syncPermissions($leaderPermissions);
        $adminSanctum->syncPermissions($leaderPermissions);

        $employeePermissions = [
            'attendance-mobile',
            'submit-leave',
        ];
        $employeeWeb->syncPermissions($employeePermissions);
        $employeeSanctum->syncPermissions($employeePermissions);

        // 4. Master Divisi
        $divIT = Division::firstOrCreate(
            ['code' => 'IT'],
            ['name' => 'Teknologi Informasi & Sistem', 'description' => 'Divisi pengembangan sistem dan infrastruktur IT']
        );
        $divOPR = Division::firstOrCreate(
            ['code' => 'OPR'],
            ['name' => 'Operasional & Lapangan', 'description' => 'Divisi operasional tambang dan site proyek']
        );
        $divHRD = Division::firstOrCreate(
            ['code' => 'HRD'],
            ['name' => 'Human Resources & General Affairs', 'description' => 'Divisi manajemen SDM dan umum']
        );
        Division::firstOrCreate(
            ['code' => 'FIN'],
            ['name' => 'Keuangan & Akuntansi', 'description' => 'Divisi pencatatan keuangan dan perpajakan']
        );

        // 5. Master Jabatan (Positions)
        $posDir = Position::firstOrCreate(['code' => 'DIR'], ['name' => 'Direktur', 'level' => 4, 'is_hr' => false]);
        $posMgr = Position::firstOrCreate(['code' => 'MGR'], ['name' => 'Manager', 'level' => 3, 'is_hr' => false]);
        $posSpv = Position::firstOrCreate(['code' => 'SPV'], ['name' => 'Supervisor / Leader', 'level' => 2, 'is_hr' => false]);
        $posHr = Position::firstOrCreate(['code' => 'HRD'], ['name' => 'HRD Officer / Manager', 'level' => 3, 'is_hr' => true]);
        $posStaff = Position::firstOrCreate(['code' => 'STAFF'], ['name' => 'Staff', 'level' => 1, 'is_hr' => false]);

        // 6. Master Lokasi Kerja
        $locPusat = WorkLocation::firstOrCreate(
            ['code' => 'HO-JKT'],
            [
                'name' => 'Kantor Pusat BSS',
                'address' => 'Jl. Jend. Sudirman Kav. 52-53, Jakarta Selatan',
                'latitude' => -6.22469400,
                'longitude' => 106.80778500,
                'radius_meters' => 150,
                'is_active' => true,
            ]
        );
        $locSite = WorkLocation::firstOrCreate(
            ['code' => 'SITE-KLM'],
            [
                'name' => 'Site Tambang Kalimantan',
                'address' => 'Area Operasional Kalimantan Timur',
                'latitude' => -0.50210600,
                'longitude' => 117.15370900,
                'radius_meters' => 300,
                'is_active' => true,
            ]
        );

        // 7. Master Jenis Ketidakhadiran & Alur Persetujuan per Tingkat
        $ltIzin = LeaveType::firstOrCreate(['code' => 'IZIN'], ['name' => 'Izin Keperluan Pribadi', 'requires_attachment' => false, 'approval_levels' => 1, 'requires_hr_approval' => false, 'is_active' => true]);
        LeaveTypeApprovalStep::firstOrCreate(['leave_type_id' => $ltIzin->id, 'step_level' => 1], ['approver_type' => LeaveTypeApprovalStep::TYPE_DIRECT_SUPERVISOR]);

        $ltSakit = LeaveType::firstOrCreate(['code' => 'SAKIT'], ['name' => 'Sakit', 'requires_attachment' => true, 'approval_levels' => 1, 'requires_hr_approval' => false, 'is_active' => true]);
        LeaveTypeApprovalStep::firstOrCreate(['leave_type_id' => $ltSakit->id, 'step_level' => 1], ['approver_type' => LeaveTypeApprovalStep::TYPE_DIRECT_SUPERVISOR]);

        $ltCuti = LeaveType::firstOrCreate(['code' => 'CUTI'], ['name' => 'Cuti Tahunan', 'requires_attachment' => false, 'approval_levels' => 2, 'requires_hr_approval' => true, 'is_active' => true]);
        LeaveTypeApprovalStep::firstOrCreate(['leave_type_id' => $ltCuti->id, 'step_level' => 1], ['approver_type' => LeaveTypeApprovalStep::TYPE_DIRECT_SUPERVISOR]);
        LeaveTypeApprovalStep::firstOrCreate(['leave_type_id' => $ltCuti->id, 'step_level' => 2], ['approver_type' => LeaveTypeApprovalStep::TYPE_HR]);

        $ltDinas = LeaveType::firstOrCreate(['code' => 'DINAS'], ['name' => 'Dinas Luar Kantor', 'requires_attachment' => false, 'approval_levels' => 1, 'requires_hr_approval' => false, 'is_active' => true]);
        LeaveTypeApprovalStep::firstOrCreate(['leave_type_id' => $ltDinas->id, 'step_level' => 1], ['approver_type' => LeaveTypeApprovalStep::TYPE_DIRECT_SUPERVISOR]);

        // 8. Akun Uji Coba + Data Employee Terpisah

        // Superadmin (Multi-role: superadmin + employee)
        $superadminUser = User::firstOrCreate(
            ['email' => 'superadmin@bss.com'],
            ['name' => 'Super Administrator BSS', 'password' => Hash::make('password')]
        );
        $superadminUser->syncRoles(['superadmin', 'employee']);
        $superadminEmp = Employee::updateOrCreate(
            ['user_id' => $superadminUser->id],
            [
                'employee_code' => 'BSS-001',
                'full_name' => 'Super Administrator BSS',
                'division_id' => $divIT->id,
                'position_id' => $posDir->id,
                'supervisor_id_1' => null,
                'supervisor_id_2' => null,
                'is_flexible_location' => true,
                'is_active' => true,
            ]
        );
        $superadminEmp->workLocations()->syncWithoutDetaching([$locPusat->id, $locSite->id]);

        // HRD (Multi-role: hr + employee)
        $hrUser = User::firstOrCreate(
            ['email' => 'hr@bss.com'],
            ['name' => 'Rina HRD BSS', 'password' => Hash::make('password')]
        );
        $hrUser->syncRoles(['hr', 'employee']);
        $hrEmp = Employee::updateOrCreate(
            ['user_id' => $hrUser->id],
            [
                'employee_code' => 'BSS-002',
                'full_name' => 'Rina HRD BSS',
                'division_id' => $divHRD->id,
                'position_id' => $posHr->id,
                'supervisor_id_1' => $superadminEmp->id,
                'supervisor_id_2' => null,
                'is_flexible_location' => false,
                'is_active' => true,
            ]
        );
        $hrEmp->workLocations()->syncWithoutDetaching([$locPusat->id]);

        // Leader Divisi IT (Multi-role: leader + employee)
        $leaderItUser = User::firstOrCreate(
            ['email' => 'admin.it@bss.com'],
            ['name' => 'Admin Divisi IT', 'password' => Hash::make('password')]
        );
        $leaderItUser->syncRoles(['leader', 'employee']);
        $leaderItEmp = Employee::updateOrCreate(
            ['user_id' => $leaderItUser->id],
            [
                'employee_code' => 'BSS-003',
                'full_name' => 'Admin Divisi IT',
                'division_id' => $divIT->id,
                'position_id' => $posMgr->id,
                'supervisor_id_1' => $superadminEmp->id,
                'supervisor_id_2' => null,
                'is_flexible_location' => false,
                'is_active' => true,
            ]
        );
        $leaderItEmp->workLocations()->syncWithoutDetaching([$locPusat->id]);

        // Leader Divisi Operasional (Multi-role: leader + employee)
        $leaderOprUser = User::firstOrCreate(
            ['email' => 'admin.opr@bss.com'],
            ['name' => 'Admin Divisi Operasional', 'password' => Hash::make('password')]
        );
        $leaderOprUser->syncRoles(['leader', 'employee']);
        $leaderOprEmp = Employee::updateOrCreate(
            ['user_id' => $leaderOprUser->id],
            [
                'employee_code' => 'BSS-004',
                'full_name' => 'Admin Divisi Operasional',
                'division_id' => $divOPR->id,
                'position_id' => $posSpv->id,
                'supervisor_id_1' => $superadminEmp->id,
                'supervisor_id_2' => null,
                'is_flexible_location' => false,
                'is_active' => true,
            ]
        );
        $leaderOprEmp->workLocations()->syncWithoutDetaching([$locPusat->id, $locSite->id]);

        // Karyawan IT (Role: employee, Atasan 1 = Leader IT, Atasan 2 = Direktur)
        $karyawanItUser = User::firstOrCreate(
            ['email' => 'karyawan.it@bss.com'],
            ['name' => 'Roy Karyawan IT', 'password' => Hash::make('password')]
        );
        $karyawanItUser->syncRoles(['employee']);
        $karyawanItEmp = Employee::updateOrCreate(
            ['user_id' => $karyawanItUser->id],
            [
                'employee_code' => 'BSS-005',
                'full_name' => 'Roy Karyawan IT',
                'division_id' => $divIT->id,
                'position_id' => $posStaff->id,
                'supervisor_id_1' => $leaderItEmp->id,
                'supervisor_id_2' => $superadminEmp->id,
                'is_flexible_location' => false,
                'is_active' => true,
            ]
        );
        $karyawanItEmp->workLocations()->syncWithoutDetaching([$locPusat->id]);

        // Karyawan Operasional (Role: employee, multi lokasi, Atasan 1 = Leader OPR, Atasan 2 = Direktur)
        $karyawanOprUser = User::firstOrCreate(
            ['email' => 'karyawan.opr@bss.com'],
            ['name' => 'Budi Staf Tambang', 'password' => Hash::make('password')]
        );
        $karyawanOprUser->syncRoles(['employee']);
        $karyawanOprEmp = Employee::updateOrCreate(
            ['user_id' => $karyawanOprUser->id],
            [
                'employee_code' => 'BSS-006',
                'full_name' => 'Budi Staf Tambang',
                'division_id' => $divOPR->id,
                'position_id' => $posStaff->id,
                'supervisor_id_1' => $leaderOprEmp->id,
                'supervisor_id_2' => $superadminEmp->id,
                'is_flexible_location' => false,
                'is_active' => true,
            ]
        );
        $karyawanOprEmp->workLocations()->syncWithoutDetaching([$locPusat->id, $locSite->id]);
    }
}
