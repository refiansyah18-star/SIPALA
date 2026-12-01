<?php

namespace App\Http\Middleware;

use Closure;
use ErrorException;
use Illuminate\Foundation\Http\MaintenanceModeBypassCookie;
use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance as BasePreventRequestsDuringMaintenance;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PreventRequestsDuringMaintenance extends BasePreventRequestsDuringMaintenance
{
    /**
     * Tangani request saat mode pemeliharaan aktif.
     * Mendukung link rahasia baik di root (`/{secret}`), `/dashboard/{secret}`,
     * `/admin/maintenance/{secret}`, maupun `?secret=...` lalu langsung mengarahkan ke Dashboard.
     */
    public function handle($request, Closure $next)
    {
        if ($this->inExceptArray($request)) {
            return $next($request);
        }

        if ($this->app->maintenanceMode()->active()) {
            try {
                $data = $this->app->maintenanceMode()->data();
            } catch (ErrorException $exception) {
                if (! $this->app->maintenanceMode()->active()) {
                    return $next($request);
                }

                throw $exception;
            }

            if (isset($data['secret']) && $data['secret'] !== '') {
                $secret = (string) $data['secret'];
                $path = trim($request->path(), '/');

                $bypassTargets = [
                    $secret => '/dashboard',
                    "dashboard/{$secret}" => '/dashboard',
                    "admin/{$secret}" => '/dashboard',
                    "admin/maintenance/{$secret}" => '/admin/maintenance',
                    "login/{$secret}" => '/dashboard',
                ];

                if (array_key_exists($path, $bypassTargets)) {
                    return $this->bypassTo($bypassTargets[$path], $secret);
                }

                if ($request->query('secret') === $secret) {
                    $cleanPath = $path === '' ? '/dashboard' : '/' . $path;
                    return $this->bypassTo($cleanPath, $secret);
                }
            }

            if ($this->hasValidBypassCookie($request, $data)) {
                return $next($request);
            }

            if (isset($data['redirect'])) {
                $path = $data['redirect'] === '/'
                    ? $data['redirect']
                    : trim($data['redirect'], '/');

                if ($request->path() !== $path) {
                    return redirect($path);
                }
            }

            if (isset($data['template'])) {
                return response(
                    $data['template'],
                    $data['status'] ?? 503,
                    $this->getHeaders($data)
                );
            }

            throw new HttpException(
                $data['status'] ?? 503,
                'Service Unavailable',
                null,
                $this->getHeaders($data)
            );
        }

        return $next($request);
    }

    /**
     * Redirect langsung ke tujuan dengan cookie bypass tanpa enkripsi ganda.
     */
    protected function bypassTo(string $targetPath, string $secret)
    {
        return redirect()->to($targetPath)->withCookie(
            MaintenanceModeBypassCookie::create($secret)
        );
    }
}
