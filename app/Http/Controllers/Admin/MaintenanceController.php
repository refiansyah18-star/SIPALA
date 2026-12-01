<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class MaintenanceController extends Controller
{
    /**
     * Show System & Maintenance Dashboard for Super Admin (Pustikom).
     */
    public function index()
    {
        // System Information
        $systemInfo = [
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'app_env' => config('app.env'),
            'app_debug' => config('app.debug') ? 'Enabled (ON)' : 'Disabled (OFF)',
            'timezone' => config('app.timezone'),
            'is_maintenance' => app()->isDownForMaintenance(),
            'db_connection' => config('database.default'),
            'server_os' => PHP_OS_FAMILY,
        ];

        // Database status & count
        $dbStatus = 'Connected';
        try {
            DB::connection()->getPdo();
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Database connection check failed: ' . $e->getMessage());
            $dbStatus = 'Disconnected';
        }

        $counts = [
            'total_users' => User::count(),
            'total_tickets' => Ticket::count(),
            'total_logs' => ActivityLog::count(),
        ];

        // Recent activity logs
        $recentLogs = ActivityLog::with('user.userType')
            ->latest('created_at')
            ->take(8)
            ->get();

        $bypassSecret = $this->resolveMaintenanceSecret();

        return view('admin.maintenance.index', compact('systemInfo', 'dbStatus', 'counts', 'recentLogs', 'bypassSecret'));
    }

    /**
     * Dapatkan token rahasia bypass maintenance yang sedang aktif, atau null jika maintenance mati.
     */
    protected function resolveMaintenanceSecret(): ?string
    {
        $downPath = storage_path('framework/down');
        if (File::exists($downPath)) {
            $downData = json_decode((string) File::get($downPath), true);
            if (!empty($downData['secret'])) {
                return (string) $downData['secret'];
            }
        }

        return null;
    }

    /**
     * Toggle Maintenance Mode (Pustikom maintenance).
     */
    public function toggleMaintenance(Request $request)
    {
        if (app()->isDownForMaintenance()) {
            Artisan::call('up');
            ActivityLog::log(
                auth()->id(),
                ActivityLog::ACTION_UPDATE,
                'SYSTEM',
                null,
                'Super Admin mengaktifkan kembali sistem (Maintenance Mode OFF)'
            );
            return redirect()->route('admin.maintenance.index')
                ->with('success', 'Sistem berhasil diaktifkan kembali (Maintenance Mode OFF).');
        } else {
            // Selalu hasilkan token acak baru setiap aktivasi agar token lama tidak dapat dipakai ulang
            $secret = 'sipala-' . bin2hex(random_bytes(16));

            // Catat log dulu sebelum sistem masuk mode maintenance
            ActivityLog::log(
                auth()->id(),
                ActivityLog::ACTION_UPDATE,
                'SYSTEM',
                null,
                'Super Admin mengaktifkan Maintenance Mode'
            );

            Artisan::call('down', [
                '--secret' => $secret,
                '--render' => 'errors::503',
            ]);

            $this->allowFlexibleBypassInMaintenanceStub();

            // Berikan cookie bypass langsung ke browser Super Admin yang mengaktifkan
            return redirect()->route('admin.maintenance.index')
                ->withCookie(\Illuminate\Foundation\Http\MaintenanceModeBypassCookie::create($secret))
                ->with('success', 'Maintenance Mode berhasil diaktifkan. Pengguna biasa kini dialihkan ke halaman pemeliharaan.');
        }
    }

    /**
     * Clear application cache, views, and routes.
     */
    public function clearCache()
    {
        Artisan::call('cache:clear');
        Artisan::call('view:clear');
        Artisan::call('route:clear');
        Artisan::call('config:clear');

        ActivityLog::log(
            auth()->id(),
            ActivityLog::ACTION_DELETE,
            'SYSTEM',
            null,
            'Super Admin membersihkan cache sistem (cache, view, route, config)'
        );

        return redirect()->route('admin.maintenance.index')
            ->with('success', 'Seluruh cache sistem (cache, view, route, config) berhasil dibersihkan.');
    }

    /**
     * Izinkan URL bypass di root (/{secret}), /dashboard/{secret}, /admin/maintenance/{secret},
     * serta query ?secret= melewati pre-boot maintenance.php menuju middleware SIPALA.
     */
    protected function allowFlexibleBypassInMaintenanceStub(): void
    {
        $maintPhp = storage_path('framework/maintenance.php');
        if (!File::exists($maintPhp)) {
            return;
        }

        $content = File::get($maintPhp);
        $pattern = '/if\s*\(\s*isset\(\$data\[\'secret\'\]\)\s*&&\s*\$_SERVER\[\'REQUEST_URI\'\]\s*===\s*\'\/\'\.\$data\[\'secret\'\]\s*\)\s*\{\s*return;\s*\}/';
        $replacement = "if (isset(\$data['secret']) && \$data['secret'] !== '') {\n"
            . "    \$reqPath = trim((string) (parse_url(\$_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? ''), '/');\n"
            . "    \$sec = (string) \$data['secret'];\n"
            . "    if (\$reqPath === \$sec || str_ends_with(\$reqPath, '/'.\$sec) || ((\$_GET['secret'] ?? null) === \$sec)) {\n"
            . "        return;\n"
            . "    }\n"
            . "}";

        $updated = preg_replace($pattern, $replacement, $content, 1, $count);
        if (is_string($updated) && $count > 0) {
            File::put($maintPhp, $updated);
        }
    }
}
