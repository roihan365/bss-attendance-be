<?php

namespace Tests\Feature;

use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use App\Models\WorkLocation;
use Carbon\Carbon;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PhaseTwoFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_online_attendance_within_work_location_radius_succeeds(): void
    {
        $user = User::where('email', 'karyawan.it@bss.com')->first();
        $location = WorkLocation::where('code', 'HO-JKT')->first();
        Sanctum::actingAs($user);

        // Coordinates exactly at HO-JKT (-6.224694, 106.807785)
        $response = $this->postJson('/api/attendance/save', [
            'type' => 'checkin',
            'timestamps' => Carbon::now()->toIso8601String(),
            'latitude' => $location->latitude,
            'longitude' => $location->longitude,
            'location_name' => 'Kantor Pusat BSS',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('attendances', [
            'user_id' => $user->id,
            'work_location_id' => $location->id,
            'is_out_of_range' => false,
        ]);
    }

    public function test_online_attendance_outside_radius_is_rejected(): void
    {
        $user = User::where('email', 'karyawan.it@bss.com')->first();
        Sanctum::actingAs($user);

        // Far away coordinates (Surabaya)
        $response = $this->postJson('/api/attendance/save', [
            'type' => 'checkin',
            'timestamps' => Carbon::now()->toIso8601String(),
            'latitude' => -7.257472,
            'longitude' => 112.752088,
            'location_name' => 'Surabaya',
        ]);

        $response->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    public function test_user_with_multiple_locations_can_checkin_at_any_assigned_location(): void
    {
        $user = User::where('email', 'karyawan.opr@bss.com')->first();
        $siteLocation = WorkLocation::where('code', 'SITE-KLM')->first();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/attendance/save', [
            'type' => 'checkin',
            'timestamps' => Carbon::now()->toIso8601String(),
            'latitude' => $siteLocation->latitude,
            'longitude' => $siteLocation->longitude,
            'location_name' => 'Site Kalimantan',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('attendances', [
            'user_id' => $user->id,
            'work_location_id' => $siteLocation->id,
            'is_out_of_range' => false,
        ]);
    }

    public function test_flexible_freelance_user_can_checkin_anywhere(): void
    {
        $user = User::where('email', 'karyawan.it@bss.com')->first();
        $user->employee->update(['is_flexible_location' => true]);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/attendance/save', [
            'type' => 'checkin',
            'timestamps' => Carbon::now()->toIso8601String(),
            'latitude' => -7.257472,
            'longitude' => 112.752088,
            'location_name' => 'Lapangan Bebas',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('attendances', [
            'user_id' => $user->id,
            'is_out_of_range' => false,
        ]);
    }

    public function test_offline_sync_outside_radius_is_accepted_with_out_of_range_flag(): void
    {
        $user = User::where('email', 'karyawan.it@bss.com')->first();
        Sanctum::actingAs($user);

        $uuid = (string) Str::uuid();
        $response = $this->postJson('/api/attendance/sync-offline', [
            'attendances' => [
                [
                    'uuid' => $uuid,
                    'type' => 'checkin',
                    'timestamps' => Carbon::now()->toIso8601String(),
                    'latitude' => -7.257472,
                    'longitude' => 112.752088,
                    'location_name' => 'Offline Outside Radius',
                ],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('data.total_saved', 1);

        $this->assertDatabaseHas('attendances', [
            'uuid' => $uuid,
            'user_id' => $user->id,
            'is_out_of_range' => true,
        ]);
    }

    public function test_leave_request_with_spatie_media_and_multi_level_approval_flow(): void
    {
        Storage::fake('public');

        $karyawan = User::where('email', 'karyawan.it@bss.com')->first();
        $leaderIt = User::where('email', 'admin.it@bss.com')->first();
        $superadmin = User::where('email', 'superadmin@bss.com')->first();
        $hrUser = User::where('email', 'hr@bss.com')->first();
        $cutiType = LeaveType::where('code', 'CUTI')->first(); // 2 levels + HR approval

        Sanctum::actingAs($karyawan);

        $today = Carbon::today()->toDateString();
        $response = $this->post('/api/leave/requests', [
            'leave_type_id' => $cutiType->id,
            'start_date' => $today,
            'end_date' => $today,
            'reason' => 'Cuti keluarga',
            'attachment' => UploadedFile::fake()->image('bukti.jpg'),
        ], ['Accept' => 'application/json']);

        $response->assertStatus(201);
        $leaveId = $response->json('data.id');
        $leaveRequest = LeaveRequest::findOrFail($leaveId);

        // Spatie Media Library stored the attachment
        $this->assertNotNull($leaveRequest->getFirstMedia('attachment'));

        // Step 1: Leader IT (direct_supervisor), Step 2: HR (hr)
        $this->assertDatabaseHas('leave_approvals', [
            'leave_request_id' => $leaveId,
            'approver_id' => $leaderIt->id,
            'step_level' => 1,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('leave_approvals', [
            'leave_request_id' => $leaveId,
            'approver_id' => $hrUser->id,
            'step_level' => 2,
            'status' => 'pending',
        ]);

        // HR logs in to web /admin/leave-requests and sees the IT employee's request in upcoming/all divisions
        $this->actingAs($hrUser)->get('/admin/leave-requests')
            ->assertOk()
            ->assertSee('Roy Karyawan IT');

        // Step 1 approval by Leader IT -> moves to step 2 (HR)
        Sanctum::actingAs($leaderIt);
        $this->postJson("/api/leave/approvals/{$leaveId}/process", [
            'action' => 'approve',
            'notes' => 'Disetujui kepala divisi',
        ])->assertOk()->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.current_step', 2);

        // Step 2 approval by HR -> finally approved
        Sanctum::actingAs($hrUser);
        $this->postJson("/api/leave/approvals/{$leaveId}/process", [
            'action' => 'approve',
            'notes' => 'Disetujui HRD',
        ])->assertOk()->assertJsonPath('data.status', 'approved');

        // Approved leave exempts employee from attendance today
        Sanctum::actingAs($karyawan);
        $this->getJson('/api/attendance/today')
            ->assertOk()
            ->assertJsonPath('data.on_leave', true)
            ->assertJsonPath('data.can_checkin', false);
    }

    public function test_admin_dual_behavior_can_attend_mobile_and_submit_leave_to_supervisor(): void
    {
        $adminIt = User::where('email', 'admin.it@bss.com')->first();
        $location = WorkLocation::where('code', 'HO-JKT')->first();
        $izinType = LeaveType::where('code', 'IZIN')->first();

        Sanctum::actingAs($adminIt);

        // 1. Admin can clock in via mobile API
        $this->postJson('/api/attendance/save', [
            'type' => 'checkin',
            'timestamps' => Carbon::now()->toIso8601String(),
            'latitude' => $location->latitude,
            'longitude' => $location->longitude,
            'location_name' => 'Kantor Pusat BSS',
        ])->assertStatus(201);

        // 2. Admin can submit leave request, routed to their supervisor (superadmin), and cannot self-approve
        $tomorrow = Carbon::tomorrow()->toDateString();
        $leaveRes = $this->postJson('/api/leave/requests', [
            'leave_type_id' => $izinType->id,
            'start_date' => $tomorrow,
            'end_date' => $tomorrow,
            'reason' => 'Keperluan keluarga',
        ]);

        $leaveRes->assertStatus(201);
        $leaveId = $leaveRes->json('data.id');

        $this->postJson("/api/leave/approvals/{$leaveId}/process", [
            'action' => 'approve',
        ])->assertStatus(422);
    }

    public function test_superadmin_can_view_organization_hierarchy_tree(): void
    {
        $superadmin = User::where('email', 'superadmin@bss.com')->first();

        $response = $this->actingAs($superadmin)->get('/superadmin/hierarchy');

        $response->assertOk()
            ->assertSee('Pohon Hierarki Organisasi')
            ->assertSee('Super Administrator BSS')
            ->assertSee('Admin Divisi IT')
            ->assertSee('Roy Karyawan IT');
    }

    public function test_superadmin_can_configure_3_level_approval_steps_dynamically(): void
    {
        $superadmin = User::where('email', 'superadmin@bss.com')->first();

        $this->actingAs($superadmin)->post('/superadmin/leave-types', [
            'code' => 'CUTI_3T',
            'name' => 'Cuti Panjang 3 Tingkat',
            'steps' => [
                ['approver_type' => 'direct_supervisor'],
                ['approver_type' => 'indirect_supervisor'],
                ['approver_type' => 'hr'],
            ],
        ])->assertRedirect('/superadmin/leave-types');

        $leaveType = LeaveType::where('code', 'CUTI_3T')->firstOrFail();
        $this->assertEquals(3, $leaveType->approval_levels);
        $this->assertTrue($leaveType->requires_hr_approval);
        $this->assertEquals(3, $leaveType->approvalSteps()->count());
    }

    public function test_hr_can_intercept_supervisor_2_step_and_superadmin_can_bypass_flow(): void
    {
        $karyawan = User::where('email', 'karyawan.it@bss.com')->first();
        $leaderIt = User::where('email', 'admin.it@bss.com')->first();
        $hrUser = User::where('email', 'hr@bss.com')->first();
        $superadmin = User::where('email', 'superadmin@bss.com')->first();

        // Buat jenis cuti 2 tingkat: Step 1 = direct_supervisor (supervisor_id_1), Step 2 = indirect_supervisor (supervisor_id_2)
        $this->actingAs($superadmin)->post('/superadmin/leave-types', [
            'code' => 'CUTI_2SUP',
            'name' => 'Cuti 2 Atasan',
            'steps' => [
                ['approver_type' => 'direct_supervisor'],
                ['approver_type' => 'indirect_supervisor'],
            ],
        ]);
        $leaveType = LeaveType::where('code', 'CUTI_2SUP')->firstOrFail();

        // 1. Karyawan ajukan cuti
        Sanctum::actingAs($karyawan);
        $day1 = Carbon::today()->addDays(5)->toDateString();
        $res1 = $this->postJson('/api/leave/requests', [
            'leave_type_id' => $leaveType->id,
            'start_date' => $day1,
            'end_date' => $day1,
            'reason' => 'Uji HR intersep supervisor 2',
        ])->assertStatus(201);
        $leave1Id = $res1->json('data.id');

        // Step 1 disetujui Leader IT -> masuk Step 2 (supervisor_id_2 = Direktur)
        Sanctum::actingAs($leaderIt);
        $this->postJson("/api/leave/approvals/{$leave1Id}/process", [
            'action' => 'approve',
        ])->assertOk()->assertJsonPath('data.current_step', 2);

        // HR melihat antrean di mobile API dan mengintersep Step 2 (supervisor_id_2) dengan Approve!
        Sanctum::actingAs($hrUser);
        $this->getJson('/api/leave/approvals/pending')
            ->assertOk()
            ->assertJsonFragment(['id' => $leave1Id]);

        $this->postJson("/api/leave/approvals/{$leave1Id}/process", [
            'action' => 'approve',
            'notes' => 'Diintersep HR karena mendesak',
        ])->assertOk()->assertJsonPath('data.status', 'approved');

        // 2. Uji Superadmin Bypass: Karyawan ajukan cuti lagi, Superadmin langsung approve di Step 1 tanpa menunggu alur!
        Sanctum::actingAs($karyawan);
        $day2 = Carbon::today()->addDays(10)->toDateString();
        $res2 = $this->postJson('/api/leave/requests', [
            'leave_type_id' => $leaveType->id,
            'start_date' => $day2,
            'end_date' => $day2,
            'reason' => 'Uji Superadmin bypass',
        ])->assertStatus(201);
        $leave2Id = $res2->json('data.id');

        $this->actingAs($superadmin)
            ->post("/superadmin/leave-requests/{$leave2Id}/process", [
                'action' => 'approve',
                'notes' => 'Bypass langsung',
            ])->assertSessionHas('success');

        $this->assertDatabaseHas('leave_requests', [
            'id' => $leave2Id,
            'status' => 'approved',
        ]);
    }

    public function test_dashboard_and_attendance_views_render_attendance_timestamps_without_error(): void
    {
        $karyawan = User::where('email', 'karyawan.it@bss.com')->first();
        $leaderIt = User::where('email', 'admin.it@bss.com')->first();
        $superadmin = User::where('email', 'superadmin@bss.com')->first();
        $location = WorkLocation::where('code', 'HO-JKT')->first();

        Sanctum::actingAs($karyawan);
        $this->postJson('/api/attendance/save', [
            'type' => 'checkin',
            'timestamps' => Carbon::now()->toIso8601String(),
            'latitude' => $location->latitude,
            'longitude' => $location->longitude,
            'location_name' => 'Kantor Pusat BSS',
        ])->assertStatus(201);

        $this->actingAs($superadmin)->get('/dashboard')->assertOk();
        $this->actingAs($superadmin)->get('/superadmin/attendance')->assertOk();
        $this->actingAs($leaderIt)->get('/dashboard')->assertOk();
        $this->actingAs($leaderIt)->get('/admin/attendance')->assertOk();
    }
}
