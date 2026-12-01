<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserType;
use Database\Seeders\ProgramStudySeeder;
use Database\Seeders\StatusSeeder;
use Database\Seeders\UserTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AppTourTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            UserTypeSeeder::class,
            StatusSeeder::class,
            ProgramStudySeeder::class,
        ]);
    }

    protected function makeUser(string $roleName, array $overrides = []): User
    {
        $typeId = UserType::where('name', $roleName)->value('id');

        return User::create(array_merge([
            'user_type_id' => $typeId,
            'nama' => "Pengguna {$roleName}",
            'email' => strtolower($roleName) . '.' . uniqid() . '@example.com',
            'nomor_identitas' => 'ID' . random_int(100000, 999999),
            'password' => Hash::make('Password123!'),
            'auth_source' => User::AUTH_SOURCE_LOCAL,
            'is_active' => true,
        ], $overrides));
    }

    public function test_initial_login_flags_auto_start_tour_and_renders_replay_button_across_roles(): void
    {
        $roles = [
            UserType::MAHASISWA,
            UserType::ALUMNI,
            UserType::DOSEN_PEGAWAI,
            UserType::STAFF,
            UserType::ADMIN,
            UserType::SUPER_ADMIN,
        ];

        foreach ($roles as $role) {
            $user = $this->makeUser($role);

            $response = $this->actingAs($user)->get(route('dashboard'));
            $response->assertOk();
            $response->assertSee('id="replayTourBtn"', false);
            $response->assertSee('sipala-tour.js', false);
            $response->assertSee('"pageKey":"dashboard"', false);
            $response->assertSee('"autoStart":true', false);
            $response->assertSee('"roleName":"' . $role . '"', false);
        }
    }

    public function test_per_page_tour_tracking_auto_starts_on_new_pages_until_each_page_is_seen(): void
    {
        $mhs = $this->makeUser(UserType::MAHASISWA);
        $logCountBefore = ActivityLog::count();

        // 1. Dashboard starts with autoStart: true
        $dash1 = $this->actingAs($mhs)->get(route('dashboard'));
        $dash1->assertOk()->assertSee('"autoStart":true', false);

        // 2. Mark ONLY dashboard as completed
        $this->actingAs($mhs)->postJson('/tour/complete', [
            'completed' => true,
            'page' => 'dashboard',
        ])->assertOk()->assertJson([
            'status' => 'ok',
            'page' => 'dashboard',
            'mute_all' => false,
        ]);

        $this->assertSame($logCountBefore, ActivityLog::count(), 'Completing App Tour must not pollute ActivityLog');

        // 3. Dashboard now has autoStart: false, BUT Buat Pengaduan (user.tickets.create) STILL has autoStart: true!
        $this->actingAs($mhs)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('"autoStart":false', false);

        $createPage = $this->actingAs($mhs)->get(route('user.tickets.create'));
        $createPage->assertOk()
            ->assertSee('"pageKey":"user.tickets.create"', false)
            ->assertSee('"autoStart":true', false)
            ->assertSee('id="replayTourBtn"', false);

        // 4. Mark user.tickets.create as completed -> create becomes autoStart: false, while user.tickets.index is still autoStart: true!
        $this->actingAs($mhs)->postJson('/tour/complete', [
            'completed' => true,
            'page' => 'user.tickets.create',
        ])->assertOk();

        $this->actingAs($mhs)->get(route('user.tickets.create'))
            ->assertOk()
            ->assertSee('"autoStart":false', false);

        $this->actingAs($mhs)->get(route('user.tickets.index'))
            ->assertOk()
            ->assertSee('"pageKey":"user.tickets.index"', false)
            ->assertSee('"autoStart":true', false);
    }

    public function test_mute_all_disables_auto_start_on_all_unvisited_pages_while_keeping_replay_button(): void
    {
        $staff = $this->makeUser(UserType::STAFF, [
            'email' => 'staf.tour@sipala.ac.id',
        ]);

        $loginResp = $this->post('/login', [
            'login' => 'staf.tour@sipala.ac.id',
            'password' => 'Password123!',
        ]);
        $loginResp->assertRedirect(route('dashboard'));
        $loginResp->assertSessionHas('trigger_initial_tour', true);

        // User chooses "Jangan tampilkan otomatis di halaman lain" (mute_all: true)
        $this->actingAs($staff)->postJson('/tour/complete', [
            'completed' => true,
            'page' => 'dashboard',
            'mute_all' => true,
        ])->assertOk()->assertJson([
            'status' => 'ok',
            'mute_all' => true,
        ]);

        // Unvisited staff.tickets.index now has autoStart: false & muteAll: true, while keeping replay button
        $tasksResp = $this->actingAs($staff)->get(route('staff.tickets.index'));
        $tasksResp->assertOk()
            ->assertSee('"pageKey":"staff.tickets.index"', false)
            ->assertSee('"muteAll":true', false)
            ->assertSee('"autoStart":false', false)
            ->assertSee('id="replayTourBtn"', false);
    }

    public function test_ajax_dashboard_fallback_completes_per_page_tour_only_with_valid_csrf_header(): void
    {
        $admin = $this->makeUser(UserType::ADMIN);

        $this->actingAs($admin)->get(route('dashboard'))->assertOk();
        $validToken = session()->token();

        // Invalid CSRF header fails with 419
        $badResp = $this->actingAs($admin)
            ->withHeaders([
                'X-Requested-With' => 'XMLHttpRequest',
                'X-CSRF-TOKEN' => 'wrong-token',
            ])
            ->get('/dashboard?complete_tour=1&page=admin.categories.index');

        $badResp->assertStatus(419);
        $this->assertNull(Setting::getValue('tour_state_user_' . $admin->id));

        // Valid CSRF header records the specific page
        $goodResp = $this->actingAs($admin)
            ->withHeaders([
                'X-Requested-With' => 'XMLHttpRequest',
                'X-CSRF-TOKEN' => $validToken,
            ])
            ->get('/dashboard?complete_tour=1&page=admin.categories.index');

        $goodResp->assertOk()->assertJson([
            'status' => 'ok',
            'page' => 'admin.categories.index',
            'mute_all' => false,
        ]);

        $rawState = Setting::getValue('tour_state_user_' . $admin->id);
        $this->assertNotNull($rawState);
        $decoded = json_decode((string) $rawState, true);
        $this->assertContains('admin.categories.index', $decoded['pages'] ?? []);
    }

    public function test_all_authenticated_pages_render_matching_tour_page_keys_without_errors(): void
    {
        $category = \App\Models\Category::create([
            'name' => 'Layanan Akademik',
            'icon' => 'book-open',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $service = \App\Models\Service::create([
            'category_id' => $category->id,
            'name' => 'Surat Keterangan Aktif',
            'description' => 'Pembuatan surat keterangan aktif kuliah',
            'sla_duration' => 3,
            'sla_unit' => 'hari_kerja',
            'is_active' => true,
        ]);

        $mhsTypeId = UserType::where('name', UserType::MAHASISWA)->value('id');
        \App\Models\ServiceTarget::create([
            'service_id' => $service->id,
            'user_type_id' => $mhsTypeId,
        ]);

        $mhs = $this->makeUser(UserType::MAHASISWA);
        $alumni = $this->makeUser(UserType::ALUMNI, ['tahun_lulus' => 2024]);
        $staff = $this->makeUser(UserType::STAFF);
        $superAdmin = $this->makeUser(UserType::SUPER_ADMIN);

        $statusDiprosesId = \App\Models\Status::where('name', \App\Models\Status::DIPROSES)->value('id');
        $ticket = \App\Models\Ticket::create([
            'ticket_number' => 'SPL-20261201-0001',
            'user_id' => $mhs->id,
            'category_id' => $category->id,
            'service_id' => $service->id,
            'status_id' => $statusDiprosesId,
            'subject' => 'Permohonan Surat Aktif Kuliah',
            'description' => 'Mohon dibuatkan surat keterangan aktif kuliah semester ganjil.',
            'sla_duration' => 3,
            'sla_unit' => 'hari_kerja',
            'deadline' => now()->addDays(3),
        ]);

        \App\Models\TicketAssignment::create([
            'ticket_id' => $ticket->id,
            'staff_id' => $staff->id,
            'assigned_by' => $superAdmin->id,
            'assigned_at' => now(),
            'notes' => 'Segera proses',
        ]);

        $routeChecks = [
            [$mhs, route('dashboard'), 'dashboard'],
            [$mhs, route('user.tickets.create'), 'user.tickets.create'],
            [$mhs, route('user.tickets.index'), 'user.tickets.index'],
            [$mhs, route('user.tickets.show', $ticket), 'user.tickets.show'],
            [$mhs, route('user.ratings.index'), 'user.ratings.index'],
            [$alumni, route('user.alumni-profile.edit'), 'user.alumni-profile.edit'],
            [$staff, route('staff.tickets.index'), 'staff.tickets.index'],
            [$staff, route('staff.tickets.show', $ticket), 'staff.tickets.show'],
            [$superAdmin, route('admin.tickets.index'), 'admin.tickets.index'],
            [$superAdmin, route('admin.tickets.show', $ticket), 'admin.tickets.show'],
            [$superAdmin, route('admin.categories.index'), 'admin.categories.index'],
            [$superAdmin, route('admin.services.index'), 'admin.services.index'],
            [$superAdmin, route('admin.services.create'), 'admin.services.create'],
            [$superAdmin, route('admin.services.edit', $service), 'admin.services.edit'],
            [$superAdmin, route('admin.staff.index'), 'admin.staff.index'],
            [$superAdmin, route('admin.staff.create'), 'admin.staff.create'],
            [$superAdmin, route('admin.staff.edit', $staff), 'admin.staff.edit'],
            [$superAdmin, route('admin.alumni.index'), 'admin.alumni.index'],
            [$superAdmin, route('admin.ratings.index'), 'admin.ratings.index'],
            [$superAdmin, route('admin.activity-logs.index'), 'admin.activity-logs.index'],
            [$superAdmin, route('admin.maintenance.index'), 'admin.maintenance.index'],
            [$superAdmin, route('admin.admins.index'), 'admin.admins.index'],
        ];

        foreach ($routeChecks as [$actor, $url, $expectedKey]) {
            $resp = $this->actingAs($actor)->get($url);
            $resp->assertOk();
            $resp->assertSee('"pageKey":"' . $expectedKey . '"', false);
            $resp->assertSee('"autoStart":true', false);
            $resp->assertSee('id="replayTourBtn"', false);
        }
    }

    public function test_guest_cannot_call_tour_complete(): void
    {
        $this->post('/tour/complete')->assertRedirect(route('login'));
    }
}
