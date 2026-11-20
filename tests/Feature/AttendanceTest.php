<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
    }

    public function test_can_get_today_attendance_status_when_empty(): void
    {
        $response = $this->getJson('/api/attendance/today');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'checked_in' => false,
                    'checked_out' => false,
                    'can_checkin' => true,
                    'can_checkout' => false,
                    'checkin' => null,
                    'checkout' => null,
                ],
            ]);
    }

    public function test_can_save_checkin(): void
    {
        $payload = [
            'type' => 'checkin',
            'timestamps' => now()->toDateTimeString(),
            'latitude' => -6.200000,
            'longitude' => 106.816666,
            'location_name' => 'Kantor Pusat',
        ];

        $response = $this->postJson('/api/attendance/save', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Absensi berhasil disimpan.',
            ]);

        $this->assertDatabaseHas('attendances', [
            'user_id' => $this->user->id,
            'type' => 'checkin',
            'location_name' => 'Kantor Pusat',
        ]);
    }

    public function test_cannot_checkin_twice_on_same_day(): void
    {
        $payload = [
            'type' => 'checkin',
            'timestamps' => now()->toDateTimeString(),
            'latitude' => -6.200000,
            'longitude' => 106.816666,
            'location_name' => 'Kantor Pusat',
        ];

        $this->postJson('/api/attendance/save', $payload)->assertStatus(201);

        $response = $this->postJson('/api/attendance/save', $payload);
        $response->assertStatus(409)
            ->assertJson([
                'success' => false,
                'message' => 'Anda sudah melakukan checkin hari ini.',
            ]);
    }

    public function test_cannot_checkout_before_checkin(): void
    {
        $payload = [
            'type' => 'checkout',
            'timestamps' => now()->toDateTimeString(),
            'latitude' => -6.200000,
            'longitude' => 106.816666,
            'location_name' => 'Kantor Pusat',
        ];

        $response = $this->postJson('/api/attendance/save', $payload);
        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'Silakan lakukan checkin terlebih dahulu.',
            ]);
    }

    public function test_can_checkout_after_checkin(): void
    {
        // 1. Checkin
        $this->postJson('/api/attendance/save', [
            'type' => 'checkin',
            'timestamps' => now()->subHours(8)->toDateTimeString(),
            'latitude' => -6.200000,
            'longitude' => 106.816666,
            'location_name' => 'Kantor Pusat',
        ])->assertStatus(201);

        // 2. Checkout
        $response = $this->postJson('/api/attendance/save', [
            'type' => 'checkout',
            'timestamps' => now()->toDateTimeString(),
            'latitude' => -6.200000,
            'longitude' => 106.816666,
            'location_name' => 'Kantor Pusat',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Absensi berhasil disimpan.',
            ]);
    }

    public function test_sync_offline_attendances(): void
    {
        $uuid1 = (string) Str::uuid();
        $uuid2 = (string) Str::uuid();

        $payload = [
            'attendances' => [
                [
                    'uuid' => $uuid1,
                    'type' => 'checkin',
                    'timestamps' => now()->subHours(8)->toDateTimeString(),
                    'latitude' => -6.200000,
                    'longitude' => 106.816666,
                    'location_name' => 'Site Proyek',
                ],
                [
                    'uuid' => $uuid2,
                    'type' => 'checkout',
                    'timestamps' => now()->toDateTimeString(),
                    'latitude' => -6.200000,
                    'longitude' => 106.816666,
                    'location_name' => 'Site Proyek',
                ],
            ],
        ];

        $response = $this->postJson('/api/attendance/sync-offline', $payload);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'total_received' => 2,
                    'total_saved' => 2,
                    'total_skipped' => 0,
                ],
            ]);

        $this->assertDatabaseHas('attendances', ['uuid' => $uuid1]);
        $this->assertDatabaseHas('attendances', ['uuid' => $uuid2]);
    }

    public function test_can_fetch_history(): void
    {
        $this->postJson('/api/attendance/save', [
            'type' => 'checkin',
            'timestamps' => now()->toDateTimeString(),
            'latitude' => -6.200000,
            'longitude' => 106.816666,
            'location_name' => 'Kantor Pusat',
        ])->assertStatus(201);

        $response = $this->getJson('/api/attendance/history');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertCount(1, $response->json('data'));
    }
}
