<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->replace(
            \Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance::class,
            \App\Http\Middleware\PreventRequestsDuringMaintenance::class
        );

        // Wajib kecualikan cookie laravel_maintenance dari enkripsi agar middleware global
        // dapat memvalidasi bypass cookie yang dibuat controller maupun URL rahasia.
        $middleware->encryptCookies(except: [
            'laravel_maintenance',
        ]);

        $middleware->appendToGroup('web', \App\Http\Middleware\SecurityHeaders::class);

        $middleware->alias([
            'active' => \App\Http\Middleware\EnsureUserIsActive::class,
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'log.activity' => \App\Http\Middleware\LogActivity::class,
            'prevent.back' => \App\Http\Middleware\PreventBackHistory::class,
        ]);

        // Proteksi CSRF penuh aktif untuk semua form termasuk logout
        $middleware->validateCsrfTokens(except: [
            // No exceptions
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $handleCsrfMismatch = function ($request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Sesi halaman telah berakhir. Silakan muat ulang halaman.',
                ], 419);
            }

            // Jika 419 terjadi saat klik tombol Logout (misal sesi sudah habis atau logout dari tab lain),
            // langsung bersihkan sesi dan arahkan ke halaman login tanpa error.
            if ($request->is('logout')) {
                \Illuminate\Support\Facades\Auth::logout();
                if ($request->hasSession()) {
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                }

                return redirect()->route('login');
            }

            if ($request->hasSession()) {
                $request->session()->regenerateToken();
            }

            $previousUrl = url()->previous();
            $previousHost = $previousUrl ? parse_url($previousUrl, PHP_URL_HOST) : null;
            $isSameHost = $previousHost && strcasecmp($previousHost, $request->getHost()) === 0;
            $targetUrl = ($isSameHost && $previousUrl !== $request->fullUrl())
                ? $previousUrl
                : route('login');

            return redirect()->to($targetUrl)
                ->withInput($request->except(['password', 'password_confirmation', 'current_password', '_token']))
                ->withErrors([
                    'login' => 'Sesi halaman sempat diperbarui (karena pergantian tab/akun). Silakan kirim ulang.',
                ]);
        };

        $parseIniSizeToBytes = function (?string $value): int {
            $value = trim((string) $value);
            if ($value === '') {
                return 0;
            }
            $unit = strtolower(substr($value, -1));
            $number = (float) $value;

            return match ($unit) {
                'g' => (int) round($number * 1024 * 1024 * 1024),
                'm' => (int) round($number * 1024 * 1024),
                'k' => (int) round($number * 1024),
                default => (int) round($number),
            };
        };

        $handlePostTooLarge = function ($request) use ($parseIniSizeToBytes) {
            $contentLength = (int) ($request->server('CONTENT_LENGTH') ?: $request->header('Content-Length', 0));
            $postMaxBytes = $parseIniSizeToBytes((string) ini_get('post_max_size'));

            $uploadedMbNum = $contentLength > 0 ? round($contentLength / 1048576, 1) : null;
            $limitMbNum = $postMaxBytes > 0 ? round($postMaxBytes / 1048576, 1) : 40.0;

            $uploadedMbLabel = $uploadedMbNum !== null
                ? number_format($uploadedMbNum, 1, ',', '.') . ' MB'
                : null;
            $limitMbLabel = fmod($limitMbNum, 1.0) === 0.0
                ? number_format($limitMbNum, 0, ',', '.') . ' MB'
                : number_format($limitMbNum, 1, ',', '.') . ' MB';

            $message = $uploadedMbLabel
                ? "Gagal mengunggah berkas: total ukuran berkas yang dikirim ({$uploadedMbLabel}) melebihi batas maksimal server ({$limitMbLabel}). Dilarang mengunggah berkas selain format yang tertera pada keterangan dan pastikan ukuran tiap berkas tidak melebihi batas maksimal."
                : "Gagal mengunggah berkas: total ukuran berkas melebihi batas maksimal server ({$limitMbLabel}). Dilarang mengunggah berkas selain format yang tertera pada keterangan dan pastikan ukuran tiap berkas tidak melebihi batas maksimal.";

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'errors' => [
                        'attachments' => [$message],
                    ],
                ], 413);
            }

            $referer = (string) $request->headers->get('referer', '');
            $previousUrl = $referer !== '' ? $referer : url()->previous();
            $previousHost = $previousUrl ? parse_url($previousUrl, PHP_URL_HOST) : null;
            $isSameHost = $previousHost && strcasecmp($previousHost, $request->getHost()) === 0;

            if ($request->is('user/tickets')) {
                $fallbackUrl = route('user.tickets.create');
            } elseif ($request->is('alumni/register') || $request->is('alumni/daftar')) {
                $fallbackUrl = route('alumni.register');
            } elseif (preg_match('#^staff/tickets/(\d+)/status$#', $request->path(), $m)) {
                $fallbackUrl = route('staff.tickets.show', (int) $m[1]);
            } else {
                $fallbackUrl = \Illuminate\Support\Facades\Auth::check() ? route('dashboard') : route('landing');
            }

            $targetUrl = ($isSameHost && $previousUrl !== $request->fullUrl() && $previousUrl !== url('/'))
                ? $previousUrl
                : $fallbackUrl;

            // ValidatePostSize berjalan sebelum StartSession pada request HTTP nyata,
            // sehingga query parameter tervalidasi memastikan notifikasi tetap tampil saat sesi belum dimulai.
            if ($request->hasSession()) {
                return redirect()->to($targetUrl)
                    ->with('error', $message)
                    ->withErrors([
                        'attachments' => $message,
                        'proof_file' => $message,
                        'proofs' => $message,
                    ]);
            }

            $parsedTarget = parse_url($targetUrl);
            $existingQuery = [];
            if (!empty($parsedTarget['query'])) {
                parse_str($parsedTarget['query'], $existingQuery);
            }
            unset($existingQuery['upload_error'], $existingQuery['size'], $existingQuery['limit']);

            $cleanBaseUrl = strtok($targetUrl, '?') ?: $targetUrl;
            $queryParams = array_merge($existingQuery, array_filter([
                'upload_error' => 'too_large',
                'size' => $uploadedMbNum !== null ? number_format($uploadedMbNum, 1, '.', '') : null,
                'limit' => number_format($limitMbNum, 1, '.', ''),
            ], fn ($v) => $v !== null));

            return redirect()->to($cleanBaseUrl . '?' . http_build_query($queryParams));
        };

        $exceptions->render(function (\Illuminate\Http\Exceptions\PostTooLargeException $e, $request) use ($handlePostTooLarge) {
            return $handlePostTooLarge($request);
        });

        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, $request) use ($handleCsrfMismatch) {
            return $handleCsrfMismatch($request);
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, $request) use ($handleCsrfMismatch, $handlePostTooLarge) {
            $statusCode = $e->getStatusCode();

            if ($statusCode === 413 || $e->getPrevious() instanceof \Illuminate\Http\Exceptions\PostTooLargeException) {
                return $handlePostTooLarge($request);
            }

            // Laravel 11/12 mengonversi TokenMismatchException menjadi HttpException(419) sebelum render callback
            if ($statusCode === 419 || $e->getPrevious() instanceof \Illuminate\Session\TokenMismatchException) {
                return $handleCsrfMismatch($request);
            }

            $viewPath = "errors.{$statusCode}";
            if (view()->exists($viewPath)) {
                return response()->view($viewPath, ['exception' => $e], $statusCode);
            }
        });
    })->create();
