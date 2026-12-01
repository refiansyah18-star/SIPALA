<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Service;
use App\Models\ServiceField;
use App\Models\ServiceRequirement;
use App\Models\Status;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\User;
use App\Models\UserType;
use App\Services\BridgeApiService;
use Database\Seeders\ProgramStudySeeder;
use Database\Seeders\StatusSeeder;
use Database\Seeders\UserTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityAuditTest extends TestCase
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
            'nama' => "User {$roleName}",
            'email' => strtolower($roleName) . '.' . uniqid() . '@example.com',
            'nomor_identitas' => 'ID' . random_int(100000, 999999),
            'password' => Hash::make('Password123!'),
            'auth_source' => User::AUTH_SOURCE_LOCAL,
            'is_active' => true,
        ], $overrides));
    }

    protected function makeServiceForRole(string $roleName): Service
    {
        $category = Category::create([
            'name' => 'Kategori Uji ' . uniqid(),
            'description' => 'Deskripsi kategori',
            'icon' => 'folder',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $service = Service::create([
            'category_id' => $category->id,
            'name' => 'Layanan Uji ' . uniqid(),
            'description' => 'Deskripsi layanan',
            'sla_duration' => 3,
            'sla_unit' => 'hari_kerja',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $typeId = UserType::where('name', $roleName)->value('id');
        $service->targets()->create(['user_type_id' => $typeId]);

        return $service;
    }

    public function test_mime_spoofed_html_file_renamed_to_jpg_is_rejected_on_ticket_submission(): void
    {
        Storage::fake('local');
        Mail::fake();

        $mahasiswa = $this->makeUser(UserType::MAHASISWA);
        $service = $this->makeServiceForRole(UserType::MAHASISWA);

        // File berisi HTML/XSS namun berekstensi .jpg
        $spoofedFile = UploadedFile::fake()->createWithContent(
            'nota.jpg',
            '<html><body><script>alert("xss")</script></body></html>'
        );

        $response = $this->actingAs($mahasiswa)->post(route('user.tickets.store'), [
            'service_id' => $service->id,
            'subject' => 'Uji Keamanan Upload',
            'description' => 'Deskripsi minimal sepuluh karakter untuk uji keamanan upload berkas.',
            'attachments' => [$spoofedFile],
        ]);

        $response->assertSessionHasErrors('attachments.0');
        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_cannot_bypass_second_required_document_by_uploading_only_first_requirement(): void
    {
        Storage::fake('local');
        Mail::fake();

        $mahasiswa = $this->makeUser(UserType::MAHASISWA);
        $service = $this->makeServiceForRole(UserType::MAHASISWA);

        $req1 = ServiceRequirement::create([
            'service_id' => $service->id,
            'name' => 'Scan KTM',
            'is_required' => true,
            'allowed_file_types' => 'pdf,jpg,png',
            'max_file_size' => 2048,
            'max_file_count' => 1,
            'sort_order' => 1,
        ]);

        $req2 = ServiceRequirement::create([
            'service_id' => $service->id,
            'name' => 'Transkrip Nilai',
            'is_required' => true,
            'allowed_file_types' => 'pdf,jpg,png',
            'max_file_size' => 2048,
            'max_file_count' => 1,
            'sort_order' => 2,
        ]);

        $validPdf = UploadedFile::fake()->createWithContent('ktm.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF");

        $response = $this->actingAs($mahasiswa)->post(route('user.tickets.store'), [
            'service_id' => $service->id,
            'subject' => 'Uji Syarat Wajib Ganda',
            'description' => 'Deskripsi minimal sepuluh karakter untuk uji validasi syarat dokumen.',
            'attachments' => [
                $req1->id => $validPdf,
            ],
        ]);

        $response->assertSessionHasErrors("attachments.{$req2->id}");
        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_attachment_endpoint_enforces_idor_and_sets_nosniff_and_csp_headers(): void
    {
        Storage::fake('local');

        $owner = $this->makeUser(UserType::MAHASISWA);
        $otherUser = $this->makeUser(UserType::MAHASISWA);
        $service = $this->makeServiceForRole(UserType::MAHASISWA);
        $status = Status::where('name', Status::DIAJUKAN)->firstOrFail();

        $ticket = Ticket::create([
            'ticket_number' => Ticket::generateTicketNumber(),
            'user_id' => $owner->id,
            'service_id' => $service->id,
            'category_id' => $service->category_id,
            'status_id' => $status->id,
            'subject' => 'Uji IDOR Lampiran',
            'description' => 'Deskripsi uji IDOR lampiran tiket.',
            'sla_duration' => 3,
            'sla_unit' => 'hari_kerja',
            'deadline' => now()->addDays(3),
        ]);

        $filePath = 'attachments/2026/11/sample.pdf';
        Storage::disk('local')->put($filePath, "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF");

        $attachment = TicketAttachment::create([
            'ticket_id' => $ticket->id,
            'original_name' => 'sample.pdf',
            'stored_name' => 'sample.pdf',
            'file_path' => $filePath,
            'file_size' => 50,
            'mime_type' => 'application/pdf',
        ]);

        // Pengguna lain harus ditolak 403 (Anti-IDOR)
        $this->actingAs($otherUser)
            ->get(route('tickets.attachments.show', [$ticket, $attachment]))
            ->assertStatus(403);

        // Pemilik sah mendapat 200 beserta header keamanan anti-sniff & CSP
        $ownerResponse = $this->actingAs($owner)
            ->get(route('tickets.attachments.show', [$ticket, $attachment]));

        $ownerResponse->assertStatus(200);
        $ownerResponse->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString("default-src 'none'", (string) $ownerResponse->headers->get('Content-Security-Policy'));
    }

    public function test_deactivated_user_is_immediately_logged_out_from_dashboard_without_redirect_loop(): void
    {
        $alumni = $this->makeUser(UserType::ALUMNI, ['is_active' => true]);

        $this->actingAs($alumni)->get('/dashboard')->assertStatus(200);

        // Admin menonaktifkan akun saat sesi sedang berjalan
        $alumni->update(['is_active' => false]);

        $response = $this->actingAs($alumni->fresh())->get('/dashboard');
        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_security_headers_and_strict_referrer_policy_on_password_reset_route(): void
    {
        $landing = $this->get('/');
        $landing->assertStatus(200);
        $landing->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $landing->assertHeader('X-Content-Type-Options', 'nosniff');
        $landing->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $resetForm = $this->get('/alumni/reset-password/dummy-secret-token?email=test@example.com');
        $resetForm->assertStatus(200);
        $resetForm->assertHeader('Referrer-Policy', 'no-referrer');
    }

    public function test_deleting_staff_and_admin_with_activity_logs_does_not_throw_500_fk_error(): void
    {
        $superAdmin = $this->makeUser(UserType::SUPER_ADMIN);
        $adminWithLogs = $this->makeUser(UserType::ADMIN);
        $staffWithLogs = $this->makeUser(UserType::STAFF);
        $freshAdmin = $this->makeUser(UserType::ADMIN);
        $freshStaff = $this->makeUser(UserType::STAFF);

        ActivityLog::log($adminWithLogs->id, ActivityLog::ACTION_LOGIN, ActivityLog::MODULE_AUTH, null, 'Admin login');
        ActivityLog::log($staffWithLogs->id, ActivityLog::ACTION_LOGIN, ActivityLog::MODULE_AUTH, null, 'Staff login');

        // Akun dengan riwayat audit dinonaktifkan dengan aman (tanpa 500 FK error)
        $this->actingAs($superAdmin)
            ->delete(route('admin.staff.destroy', $staffWithLogs))
            ->assertRedirect(route('admin.staff.index'))
            ->assertSessionHas('info');
        $this->assertFalse($staffWithLogs->fresh()->is_active);

        $this->actingAs($superAdmin)
            ->delete(route('admin.admins.destroy', $adminWithLogs))
            ->assertRedirect(route('admin.admins.index'))
            ->assertSessionHas('info');
        $this->assertFalse($adminWithLogs->fresh()->is_active);

        // Akun baru tanpa riwayat dapat dihapus permanen
        $this->actingAs($superAdmin)
            ->delete(route('admin.staff.destroy', $freshStaff))
            ->assertRedirect(route('admin.staff.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $freshStaff->id]);

        $this->actingAs($superAdmin)
            ->delete(route('admin.admins.destroy', $freshAdmin))
            ->assertRedirect(route('admin.admins.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $freshAdmin->id]);
    }

    public function test_service_field_options_are_stored_as_array_and_deletable_without_crash(): void
    {
        $admin = $this->makeUser(UserType::ADMIN);
        $service = $this->makeServiceForRole(UserType::MAHASISWA);

        $this->actingAs($admin)->post(route('admin.services.fields.store', $service), [
            'label' => 'Semester',
            'field_type' => 'select',
            'options' => 'Ganjil, Genap',
            'is_required' => '1',
        ])->assertRedirect(route('admin.services.edit', $service));

        $field = ServiceField::where('service_id', $service->id)->firstOrFail();
        $this->assertIsArray($field->options);
        $this->assertSame(['Ganjil', 'Genap'], $field->options);

        $this->actingAs($admin)
            ->delete(route('admin.services.fields.destroy', [$service, $field]))
            ->assertRedirect(route('admin.services.edit', $service))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('service_fields', ['id' => $field->id]);
    }

    public function test_public_webroot_does_not_expose_erd_html_and_v1_token_has_no_hardcoded_secret(): void
    {
        $this->assertFileDoesNotExist(public_path('erd.html'));

        config(['services.bridge.v1_token' => '']);
        $bridge = new BridgeApiService();
        $this->assertNull($bridge->getFakultas());
    }

    public function test_public_ticket_tracker_and_my_tickets_search_filter_enforce_privacy_and_idor(): void
    {
        $owner = $this->makeUser(UserType::MAHASISWA, ['nama' => 'Ahmad Refiansyah']);
        $otherUser = $this->makeUser(UserType::MAHASISWA, ['nama' => 'Budi Santoso']);
        $service = $this->makeServiceForRole(UserType::MAHASISWA);
        $status = Status::where('name', Status::DIPROSES)->firstOrFail();

        Ticket::create([
            'ticket_number' => 'SIPALA-2026-000777',
            'user_id' => $owner->id,
            'service_id' => $service->id,
            'category_id' => $service->category_id,
            'status_id' => $status->id,
            'subject' => 'Subjek Rahasia Pemohon',
            'description' => 'Deskripsi privat pemohon.',
            'sla_duration' => 3,
            'sla_unit' => 'hari_kerja',
            'deadline' => now()->addDays(3),
        ]);

        // 1. Pelacakan publik di Landing Page menampilkan stepper & menyamarkan nama pemohon tanpa membocorkan subjek privat
        $publicTrack = $this->get('/?track=SIPALA-2026-000777');
        $publicTrack->assertStatus(200)
            ->assertSee('SIPALA-2026-000777')
            ->assertSee($service->name)
            ->assertSee('Ahmad R.')
            ->assertDontSee('Subjek Rahasia Pemohon');

        // 2. Dashboard user tidak lagi menampilkan panel lacak tiket
        $this->actingAs($owner)->get('/dashboard')
            ->assertStatus(200)
            ->assertDontSee('Lacak Progres Tiket Pengaduan');

        // 3. Filter pencarian pada halaman "Tiket Saya" menemukan tiket milik pemilik sendiri
        $this->actingAs($owner)->get('/user/tickets?search=SIPALA-2026-000777')
            ->assertStatus(200)
            ->assertSee('SIPALA-2026-000777')
            ->assertSee('Subjek Rahasia Pemohon');

        // 4. Anti-IDOR: Pengguna lain tidak bisa menemukan tiket milik $owner lewat pencarian Tiket Saya
        $this->actingAs($otherUser)->get('/user/tickets?search=SIPALA-2026-000777')
            ->assertStatus(200)
            ->assertDontSee('Subjek Rahasia Pemohon')
            ->assertSee('Tidak ada tiket yang sesuai');
    }

    public function test_zip_and_oversized_files_are_rejected_with_clear_format_and_mb_notifications(): void
    {
        Storage::fake('local');
        Mail::fake();

        $mahasiswa = $this->makeUser(UserType::MAHASISWA);
        $service = $this->makeServiceForRole(UserType::MAHASISWA);

        // 1. Upload file .zip (format dilarang) -> ditolak dengan notifikasi jelas beserta format yang diizinkan
        $zipFile = UploadedFile::fake()->create('dokumen_tugas.zip', 500, 'application/zip');
        $zipResponse = $this->actingAs($mahasiswa)
            ->from(route('user.tickets.create'))
            ->post(route('user.tickets.store'), [
                'service_id' => $service->id,
                'subject' => 'Uji Upload ZIP',
                'description' => 'Deskripsi minimal sepuluh karakter untuk uji penolakan berkas zip.',
                'attachments' => [$zipFile],
            ]);

        $zipResponse->assertRedirect(route('user.tickets.create'));
        $zipResponse->assertSessionHasErrors('attachments.0');
        $zipErrors = session('errors')->get('attachments.0');
        $this->assertStringContainsString('Dilarang mengunggah berkas', $zipErrors[0]);
        $this->assertStringContainsString('.zip', $zipErrors[0]);
        $this->assertStringContainsString('PDF, JPG, JPEG, PNG, DOC, DOCX', $zipErrors[0]);

        // 2. Upload file PDF melebihi 5 MB -> ditolak dengan notifikasi ukuran MB aktual & batas maksimal
        $oversizedPdf = UploadedFile::fake()->createWithContent(
            'berkas_besar.pdf',
            "%PDF-1.4\n" . str_repeat('A', 6 * 1024 * 1024)
        );
        $sizeResponse = $this->actingAs($mahasiswa)
            ->from(route('user.tickets.create'))
            ->post(route('user.tickets.store'), [
                'service_id' => $service->id,
                'subject' => 'Uji Upload Oversized',
                'description' => 'Deskripsi minimal sepuluh karakter untuk uji batas maksimal ukuran berkas.',
                'attachments' => [$oversizedPdf],
            ]);

        $sizeResponse->assertRedirect(route('user.tickets.create'));
        $sizeResponse->assertSessionHasErrors('attachments.0');
        $sizeErrors = session('errors')->get('attachments.0');
        $this->assertStringContainsString('melebihi batas maksimal yang diizinkan (5 MB)', $sizeErrors[0]);
        $this->assertStringContainsString('MB', $sizeErrors[0]);

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_post_too_large_exception_redirects_cleanly_with_visible_mb_notification(): void
    {
        $mahasiswa = $this->makeUser(UserType::MAHASISWA);
        $createUrl = route('user.tickets.create');

        // Hitung ukuran yang pasti melampaui post_max_size PHP pada environment ini
        $rawPostMax = trim((string) ini_get('post_max_size'));
        $unit = strtolower(substr($rawPostMax, -1));
        $num = (float) $rawPostMax;
        $postMaxBytes = match ($unit) {
            'g' => (int) round($num * 1024 * 1024 * 1024),
            'm' => (int) round($num * 1024 * 1024),
            'k' => (int) round($num * 1024),
            default => (int) round($num),
        };
        $oversizedContentLength = max($postMaxBytes, 41943040) + (20 * 1024 * 1024);

        // 1. Browser POST (HTML) dengan Referer tidak boleh crash 413; harus redirect 302 kembali ke form dengan notifikasi jelas
        $response = $this->actingAs($mahasiswa)
            ->call('POST', route('user.tickets.store'), [], [], [], [
                'HTTP_REFERER' => $createUrl,
                'CONTENT_LENGTH' => (string) $oversizedContentLength,
            ]);

        $response->assertStatus(302);
        $redirectTarget = $response->headers->get('Location');
        $this->assertStringStartsWith($createUrl, (string) $redirectTarget);

        // Ikuti redirect dan pastikan notifikasi merah ukuran MB tampil di halaman
        $followUp = $this->actingAs($mahasiswa)->get((string) $redirectTarget);
        $followUp->assertStatus(200);
        $followUp->assertSee('melebihi batas maksimal server');
        $followUp->assertSee('MB');

        // 2. Bahkan jika header Referer tidak ada, tetap fallback aman ke halaman formulir tiket
        $noRefererResp = $this->actingAs($mahasiswa)
            ->call('POST', route('user.tickets.store'), [], [], [], [
                'CONTENT_LENGTH' => (string) $oversizedContentLength,
            ]);
        $noRefererResp->assertStatus(302);
        $this->assertStringStartsWith($createUrl, (string) $noRefererResp->headers->get('Location'));

        // 3. Request JSON mengembalikan 413 JSON terstruktur dalam bahasa Indonesia
        $jsonResponse = $this->actingAs($mahasiswa)
            ->call('POST', route('user.tickets.store'), [], [], [], [
                'CONTENT_LENGTH' => (string) $oversizedContentLength,
                'HTTP_ACCEPT' => 'application/json',
            ]);

        $jsonResponse->assertStatus(413)
            ->assertJsonStructure(['message', 'errors' => ['attachments']]);
    }

    public function test_dashboards_render_interactive_charts_and_admin_staff_can_export_pdf_and_csv_reports(): void
    {
        $admin = $this->makeUser(UserType::ADMIN);
        $staff1 = $this->makeUser(UserType::STAFF, ['nama' => 'Staf Satu']);
        $staff2 = $this->makeUser(UserType::STAFF, ['nama' => 'Staf Dua']);
        $mahasiswa = $this->makeUser(UserType::MAHASISWA);
        $service = $this->makeServiceForRole(UserType::MAHASISWA);
        $statusDiproses = Status::where('name', Status::DIPROSES)->firstOrFail();

        $ticketStaff1 = Ticket::create([
            'ticket_number' => 'SIPALA-2026-000801',
            'user_id' => $mahasiswa->id,
            'service_id' => $service->id,
            'category_id' => $service->category_id,
            'status_id' => $statusDiproses->id,
            'subject' => 'Tiket Tugas Staf Satu',
            'description' => 'Deskripsi tiket staf satu.',
            'sla_duration' => 3,
            'sla_unit' => 'hari_kerja',
            'deadline' => now()->addDays(3),
        ]);
        $ticketStaff1->assignments()->create([
            'staff_id' => $staff1->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'is_active' => true,
        ]);

        $ticketStaff2 = Ticket::create([
            'ticket_number' => 'SIPALA-2026-000802',
            'user_id' => $mahasiswa->id,
            'service_id' => $service->id,
            'category_id' => $service->category_id,
            'status_id' => $statusDiproses->id,
            'subject' => 'Tiket Rahasia Staf Dua',
            'description' => 'Deskripsi tiket staf dua.',
            'sla_duration' => 3,
            'sla_unit' => 'hari_kerja',
            'deadline' => now()->addDays(3),
        ]);
        $ticketStaff2->assignments()->create([
            'staff_id' => $staff2->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'is_active' => true,
        ]);

        // 1. Landing Page, Admin Dashboard, dan Staff Dashboard memuat Donut (Tiket per Kategori) & Bar Chart (Status)
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('landingDonutChart')
            ->assertSee('Tiket per kategori')
            ->assertSee('landingBarChart')
            ->assertSee('Status seluruh tiket')
            ->assertSee('sipala-charts.js');

        $this->actingAs($admin)->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('adminDonutChart')
            ->assertSee('Tiket per Kategori')
            ->assertSee('adminBarChart')
            ->assertSee('Status Seluruh Tiket')
            ->assertSee('Laporan PDF')
            ->assertSee('Laporan CSV')
            ->assertSee('Tandai dibaca');

        $this->actingAs($staff1)->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('staffDonutChart')
            ->assertSee('Tugas per Kategori')
            ->assertSee('staffBarChart')
            ->assertSee('Status Tugas Saya')
            ->assertSee('Laporan PDF')
            ->assertSee('Laporan CSV');

        // User Dashboard lonceng menampilkan notifikasi setiap status pengaduan beserta fitur tandai dibaca
        $this->actingAs($mahasiswa)->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('SIPALA-2026-000801')
            ->assertSee('Diproses')
            ->assertSee('Tandai dibaca');

        // 2. Admin dapat mengunduh laporan PDF & CSV berisi seluruh tiket
        $adminPdf = $this->actingAs($admin)->get(route('admin.reports.export', ['format' => 'pdf']));
        $adminPdf->assertStatus(200);
        $adminPdf->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', (string) $adminPdf->getContent());
        $this->assertStringContainsString('SIPALA-2026-000801', (string) $adminPdf->getContent());
        $this->assertStringContainsString('SIPALA-2026-000802', (string) $adminPdf->getContent());

        $adminCsv = $this->actingAs($admin)->get(route('admin.reports.export', ['format' => 'csv']));
        $adminCsv->assertStatus(200);
        $csvBody = (string) $adminCsv->getContent();
        $this->assertStringContainsString('SIPALA-2026-000801', $csvBody);
        $this->assertStringContainsString('SIPALA-2026-000802', $csvBody);

        // 3. Staf dapat mengunduh laporan PDF & CSV khusus tiket yang ditugaskan kepadanya (Anti-IDOR)
        $staffPdf = $this->actingAs($staff1)->get(route('staff.reports.export', ['format' => 'pdf']));
        $staffPdf->assertStatus(200);
        $staffPdf->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', (string) $staffPdf->getContent());
        $this->assertStringContainsString('SIPALA-2026-000801', (string) $staffPdf->getContent());
        $this->assertStringNotContainsString('SIPALA-2026-000802', (string) $staffPdf->getContent());

        $staffCsv = $this->actingAs($staff1)->get(route('staff.reports.export', ['format' => 'csv']));
        $staffCsv->assertStatus(200);
        $staffCsvBody = (string) $staffCsv->getContent();
        $this->assertStringContainsString('SIPALA-2026-000801', $staffCsvBody);
        $this->assertStringNotContainsString('SIPALA-2026-000802', $staffCsvBody);

        // 4. Mahasiswa tidak boleh mengakses endpoint laporan Admin maupun Staf
        $this->actingAs($mahasiswa)->get(route('admin.reports.export', ['format' => 'pdf']))->assertStatus(403);
        $this->actingAs($mahasiswa)->get(route('staff.reports.export', ['format' => 'csv']))->assertStatus(403);

        // 5. Halaman Maintenance (503 & /admin/maintenance) menggunakan ilustrasi flat retro maintenance.png yang ringkas
        $this->assertFileDoesNotExist(public_path('images/maint-bot.png'));
        $this->assertFileDoesNotExist(public_path('images/maint-scene.png'));
        $this->assertFileDoesNotExist(public_path('images/maintenance-illustration.jpg'));
        $this->assertFileExists(public_path('images/maintenance.png'));

        $rendered503 = view('errors.503')->render();
        $this->assertStringContainsString('Pemeliharaan Sistem', $rendered503);
        $this->assertStringContainsString('Sistem Sedang Dalam Pemeliharaan', $rendered503);
        $this->assertStringContainsString('Muat Ulang Halaman', $rendered503);
        $this->assertStringContainsString('/images/maintenance.png', $rendered503);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $rendered503);
        $this->assertStringNotContainsString('maint-bot.png', $rendered503);
        $this->assertStringNotContainsString('FIXING SERVER', $rendered503);

        $superAdmin = $this->makeUser(UserType::SUPER_ADMIN);
        $this->actingAs($superAdmin)->get(route('admin.maintenance.index'))
            ->assertStatus(200)
            ->assertSee('Status &amp; Pemeliharaan Sistem (Pustikom)', false)
            ->assertDontSee('Link Bypass Admin');

        // 6. Pastikan cookie laravel_maintenance tidak terenkripsi, token acak per aktivasi, dan bypass tidak memberi akses login/admin
        $encryptMiddleware = app(\Illuminate\Cookie\Middleware\EncryptCookies::class);
        $this->assertTrue($encryptMiddleware->isDisabled('laravel_maintenance'));

        $this->actingAs($superAdmin)->post(route('admin.maintenance.toggle'));
        $this->assertTrue(app()->isDownForMaintenance());

        $secret = '';
        try {
            $downData = json_decode((string) file_get_contents(storage_path('framework/down')), true);
            $secret = (string) ($downData['secret'] ?? '');
            $this->assertNotEmpty($secret);
            $this->assertStringStartsWith('sipala-', $secret);
            $this->assertNotSame('sipala-maint-9ad22c089cf714f184c5b3f4dc432cf1', $secret);

            $maintMw = app(\App\Http\Middleware\PreventRequestsDuringMaintenance::class);
            $bypassCookieValue = null;

            foreach (["/{$secret}", "/dashboard/{$secret}"] as $bypassUrl) {
                $bypassReq = \Illuminate\Http\Request::create($bypassUrl, 'GET');
                $bypassRes = $maintMw->handle($bypassReq, fn () => response('next'));
                $this->assertSame(302, $bypassRes->getStatusCode());
                $this->assertStringEndsWith('/dashboard', (string) $bypassRes->headers->get('Location'));

                foreach ($bypassRes->headers->getCookies() as $cookie) {
                    if ($cookie->getName() === 'laravel_maintenance') {
                        $bypassCookieValue = $cookie->getValue();
                    }
                }
            }

            $this->assertNotEmpty($bypassCookieValue);

            // Tanpa cookie bypass, route admin maintenance diblokir 503; dengan cookie bypass Super Admin dapat mengakses dan melihat link dinamis
            $this->actingAs($superAdmin)->get(route('admin.maintenance.index'))
                ->assertStatus(503);

            $this->actingAs($superAdmin)
                ->withUnencryptedCookie('laravel_maintenance', $bypassCookieValue)
                ->get(route('admin.maintenance.index'))
                ->assertStatus(200)
                ->assertSee('Link Bypass Admin')
                ->assertSee($secret);

            // Tamu yang punya link/cookie bypass tetap tidak otomatis login dan tetap ditolak ke halaman login
            \Illuminate\Support\Facades\Auth::logout();
            $this->app['auth']->forgetGuards();
            session()->flush();

            $this->withUnencryptedCookie('laravel_maintenance', $bypassCookieValue)
                ->get('/dashboard')
                ->assertRedirect(route('login'));
            $this->assertGuest();

            $this->withUnencryptedCookie('laravel_maintenance', $bypassCookieValue)
                ->get(route('admin.maintenance.index'))
                ->assertRedirect(route('login'));
            $this->assertGuest();

            // Saat maintenance aktif, akun non-admin (mis. STAFF) ditolak login meski memiliki cookie bypass
            $mockBridge = \Mockery::mock(\App\Services\BridgeApiService::class);
            $mockBridge->shouldReceive('authenticate')->andReturn([
                'success' => false,
                'error_type' => 'INVALID_CREDENTIALS',
                'message' => 'Invalid',
                'data' => null,
            ]);
            $this->app->instance(\App\Services\BridgeApiService::class, $mockBridge);

            $staffUser = $this->makeUser(UserType::STAFF);
            $staffUser->update([
                'password' => 'Rahasia123!',
                'auth_source' => \App\Models\User::AUTH_SOURCE_LOCAL,
            ]);
            $this->withUnencryptedCookie('laravel_maintenance', $bypassCookieValue)
                ->post(route('login.submit'), [
                    'login' => $staffUser->email,
                    'password' => 'Rahasia123!',
                ])
                ->assertSessionHasErrors('login');
            $this->assertGuest();

            // Super Admin tetap dapat login untuk pemeliharaan sistem
            $superAdmin->update([
                'password' => 'Rahasia123!',
                'auth_source' => \App\Models\User::AUTH_SOURCE_LOCAL,
            ]);
            $this->withUnencryptedCookie('laravel_maintenance', $bypassCookieValue)
                ->post(route('login.submit'), [
                    'login' => $superAdmin->email,
                    'password' => 'Rahasia123!',
                ])
                ->assertRedirect(route('dashboard'));
            $this->assertAuthenticatedAs($superAdmin);
        } finally {
            \Illuminate\Support\Facades\Artisan::call('up');
        }

        // Setelah maintenance dimatikan, link bypass lama maupun token terakhir tidak aktif lagi (404)
        $this->get('/sipala-maint-9ad22c089cf714f184c5b3f4dc432cf1')->assertStatus(404);
        $this->get("/{$secret}")->assertStatus(404);
    }

    public function test_prehosting_hardening_guards_array_dos_race_conditions_and_exports(): void
    {
        Mail::fake();

        $admin = $this->makeUser(UserType::ADMIN);
        $mahasiswa = $this->makeUser(UserType::MAHASISWA);
        $alumni = $this->makeUser(UserType::ALUMNI);
        $service = $this->makeServiceForRole(UserType::MAHASISWA);

        // 1. Array query/form parameters tidak boleh memicu HTTP 500 (Array to string conversion)
        $this->get('/?track[]=malicious')->assertStatus(200);
        $this->actingAs($mahasiswa)->get('/user/tickets?search[]=abc&status[]=DIAJUKAN')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/tickets?search[]=abc&category_id[]=1&staff_id[]=1')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/activity-logs?search[]=abc&action[]=LOGIN')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/ratings?score[]=5&category_id[]=1')->assertStatus(200);
        $this->actingAs($alumni)->put(route('user.alumni-profile.update'), [
            'email' => ['not-a-string'],
            'no_hp' => ['0812'],
        ])->assertSessionHasErrors(['email', 'no_hp']);

        // 2. Custom field date array payload & checkbox option invalid ditolak lewat validation (bukan 500)
        $dateField = $service->fields()->create([
            'label' => 'Tanggal Kejadian',
            'field_type' => 'date',
            'is_required' => false,
            'sort_order' => 1,
        ]);
        $checkboxField = $service->fields()->create([
            'label' => 'Komponen Bermasalah',
            'field_type' => 'checkbox',
            'options' => ['KRS', 'KHS'],
            'is_required' => false,
            'sort_order' => 2,
        ]);

        $this->actingAs($mahasiswa)->post(route('user.tickets.store'), [
            'service_id' => $service->id,
            'subject' => 'Uji Custom Field Ketat',
            'description' => 'Deskripsi minimal sepuluh karakter untuk uji validasi custom field.',
            'fields' => [
                $dateField->id => ['2026-11-29'],
                $checkboxField->id => ['Opsi Palsu'],
            ],
        ])->assertSessionHasErrors(["fields.{$dateField->id}", "fields.{$checkboxField->id}"]);

        // 3. Admin dilarang menyimpan tipe file berbahaya pada ServiceRequirement
        $this->actingAs($admin)->post(route('admin.services.requirements.store', $service), [
            'name' => 'Syarat Uji',
            'allowed_file_types' => 'php,html',
            'max_file_size' => 1024,
            'max_file_count' => 1,
        ])->assertSessionHasErrors('allowed_file_types');

        // 4. Generate nomor tiket melampaui 6 digit (1.000.000+) tetap berurut dan tidak wrap ke 000001
        $status = Status::where('name', Status::DIAJUKAN)->firstOrFail();
        $year = date('Y');
        $largeTicket = Ticket::create([
            'ticket_number' => "SIPALA-{$year}-1000000",
            'user_id' => $mahasiswa->id,
            'service_id' => $service->id,
            'category_id' => $service->category_id,
            'status_id' => $status->id,
            'subject' => 'Tiket Nomor Besar',
            'description' => 'Pengujian penomoran tiket tujuh digit.',
            'sla_duration' => 3,
            'sla_unit' => 'hari_kerja',
            'deadline' => now()->addDays(3),
        ]);
        $this->assertSame("SIPALA-{$year}-1000001", Ticket::generateTicketNumber());

        // 5. Raw CSV exporter menetralkan rumus & tidak membungkus ="..." dengan petik ganda tidak aman
        $exporter = app(\App\Services\TicketReportExporter::class);
        $evilUser = $this->makeUser(UserType::MAHASISWA, ['nomor_identitas' => '123"=CMD|calc']);
        $largeTicket->setRelation('user', $evilUser->load('userType'));
        $rawCsvResp = $exporter->export(collect([$largeTicket]), 'raw_csv', ['scope_slug' => 'Test']);
        ob_start();
        $rawCsvResp->sendContent();
        $csvOutput = (string) ob_get_clean();
        $this->assertStringNotContainsString('="', $csvOutput);

        // 6. Helper role pada User tanpa relasi & SLA pada Ticket tanpa deadline aman dari null crash
        $unsavedUser = new User();
        $this->assertFalse($unsavedUser->isAdmin());
        $this->assertFalse($unsavedUser->isPengelola());
        $this->assertFalse($unsavedUser->isEndUser());

        $unsavedTicket = new Ticket();
        $this->assertSame('NORMAL', $unsavedTicket->sla_status);

        // 7. JS chart renderer tidak menyisipkan shortLabel/color mentah lewat innerHTML
        $chartsJs = file_get_contents(public_path('js/sipala-charts.js'));
        $this->assertStringNotContainsString('li.innerHTML', (string) $chartsJs);
        $this->assertStringNotContainsString('col.innerHTML', (string) $chartsJs);
    }

    public function test_ticket_detail_views_render_stretched_chat_layout_for_admin_staff_and_user(): void
    {
        $admin = $this->makeUser(UserType::ADMIN);
        $staff = $this->makeUser(UserType::STAFF);
        $mahasiswa = $this->makeUser(UserType::MAHASISWA);
        $service = $this->makeServiceForRole(UserType::MAHASISWA);
        $statusDiproses = Status::where('name', Status::DIPROSES)->firstOrFail();

        $ticket = Ticket::create([
            'ticket_number' => Ticket::generateTicketNumber(),
            'user_id' => $mahasiswa->id,
            'service_id' => $service->id,
            'category_id' => $service->category_id,
            'status_id' => $statusDiproses->id,
            'subject' => 'Uji Layout Chat Detail Tiket',
            'description' => 'Memastikan tampilan chat detail tiket di admin, staf, dan user merender dengan benar.',
            'sla_duration' => 3,
            'sla_unit' => 'hari_kerja',
            'deadline' => now()->addDays(3),
        ]);

        \App\Models\TicketAssignment::create([
            'ticket_id' => $ticket->id,
            'staff_id' => $staff->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'notes' => 'Mohon segera ditindaklanjuti.',
        ]);

        \App\Models\TicketMessage::create([
            'ticket_id' => $ticket->id,
            'user_id' => $staff->id,
            'message' => 'datanya kurang',
        ]);

        $adminResp = $this->actingAs($admin)->get(route('admin.tickets.show', $ticket));
        $adminResp->assertStatus(200);
        $adminResp->assertSee('ticket-detail-grid', false);
        $adminResp->assertSee('ticket-chat-slot', false);
        $adminResp->assertSee('ticket-chat-card', false);
        $adminResp->assertSee('datanya kurang');

        $staffResp = $this->actingAs($staff)->get(route('staff.tickets.show', $ticket));
        $staffResp->assertStatus(200);
        $staffResp->assertSee('ticket-detail-grid', false);
        $staffResp->assertSee('ticket-chat-slot', false);
        $staffResp->assertSee('ticket-chat-card', false);
        $staffResp->assertSee('datanya kurang');

        $userResp = $this->actingAs($mahasiswa)->get(route('user.tickets.show', $ticket));
        $userResp->assertStatus(200);
        $userResp->assertSee('user-chat-slot', false);
        $userResp->assertSee('ticket-chat', false);
        $userResp->assertSee('datanya kurang');
    }
}
