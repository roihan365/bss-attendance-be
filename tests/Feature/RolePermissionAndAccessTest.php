<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolePermissionAndAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_karyawan_cannot_access_web_dashboard(): void
    {
        $karyawan = User::where('email', 'karyawan.it@bss.com')->first();

        $response = $this->actingAs($karyawan)->get('/dashboard');

        // Harus diredirect ke login dengan alert error
        $response->assertRedirect('/login');
        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_karyawan_cannot_login_via_web_form(): void
    {
        $response = $this->post('/login', [
            'email' => 'karyawan.it@bss.com',
            'password' => 'password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_admin_can_access_web_dashboard_and_division_attendance(): void
    {
        $admin = User::where('email', 'admin.it@bss.com')->first();

        $response = $this->actingAs($admin)->get('/dashboard');
        $response->assertOk();
        $response->assertSee('Dashboard Divisi');

        $responseDiv = $this->actingAs($admin)->get('/admin/attendance');
        $responseDiv->assertOk();
        $responseDiv->assertSee('Riwayat Absensi Divisi');
    }

    public function test_admin_cannot_access_superadmin_routes(): void
    {
        $admin = User::where('email', 'admin.it@bss.com')->first();

        $response = $this->actingAs($admin)->get('/superadmin/roles');
        $response->assertStatus(403);

        $responseDiv = $this->actingAs($admin)->get('/superadmin/divisions');
        $responseDiv->assertStatus(403);
    }

    public function test_superadmin_can_access_dashboard_and_all_management_modules(): void
    {
        $superadmin = User::where('email', 'superadmin@bss.com')->first();

        // Dashboard
        $response = $this->actingAs($superadmin)->get('/dashboard');
        $response->assertOk();
        $response->assertSee('Pemantauan data absensi lintas divisi');

        // Roles & Permissions
        $responseRoles = $this->actingAs($superadmin)->get('/superadmin/roles');
        $responseRoles->assertOk();
        $responseRoles->assertSee('Manajemen Role & Hak Akses');

        // Divisions
        $responseDiv = $this->actingAs($superadmin)->get('/superadmin/divisions');
        $responseDiv->assertOk();
        $responseDiv->assertSee('Master Data Divisi');

        // Users
        $responseUsers = $this->actingAs($superadmin)->get('/superadmin/users');
        $responseUsers->assertOk();
        $responseUsers->assertSee('Manajemen Karyawan');
    }

    public function test_superadmin_can_create_new_role_dynamically(): void
    {
        $superadmin = User::where('email', 'superadmin@bss.com')->first();

        $response = $this->actingAs($superadmin)->post('/superadmin/roles', [
            'name' => 'manager_operasional',
            'permissions' => ['view-dashboard', 'view-division-attendance'],
        ]);

        $response->assertRedirect('/superadmin/roles');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('roles', [
            'name' => 'manager_operasional',
            'guard_name' => 'web',
        ]);
    }

    public function test_superadmin_can_create_division(): void
    {
        $superadmin = User::where('email', 'superadmin@bss.com')->first();

        $response = $this->actingAs($superadmin)->post('/superadmin/divisions', [
            'code' => 'LOG',
            'name' => 'Logistik & Gudang',
            'description' => 'Divisi distribusi dan persediaan',
        ]);

        $response->assertRedirect('/superadmin/divisions');
        $this->assertDatabaseHas('divisions', [
            'code' => 'LOG',
            'name' => 'Logistik & Gudang',
        ]);
    }

    public function test_api_login_returns_roles_permissions_and_division(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'karyawan.it@bss.com',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'sukses login',
            ]);

        $data = $response->json('data');
        $this->assertNotEmpty($data['token']);
        $this->assertEquals(['employee'], $data['user']['roles']);
        $this->assertContains('attendance-mobile', $data['user']['permissions']);
        $this->assertEquals('IT', $data['user']['employee']['division']['code']);
    }
}
