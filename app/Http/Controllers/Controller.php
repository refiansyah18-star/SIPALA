<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Ambil input query/form sebagai string yang aman (mengabaikan array agar tidak memicu Array-to-string error).
     */
    protected function scalarStringInput(Request $request, string $key, string $default = ''): string
    {
        $val = $request->input($key);
        if (is_string($val) || is_int($val) || is_float($val)) {
            return trim((string) $val);
        }

        return $default;
    }

    /**
     * Bersihkan nama berkas untuk header Content-Disposition agar aman dari header injection/exception.
     */
    protected function sanitizeDownloadFilename(?string $name, string $fallback = 'dokumen'): string
    {
        $base = basename(str_replace(["\r", "\n", "\0", '\\', '/'], '-', (string) $name));
        $clean = preg_replace('/["\';<>|*?]+/', '', $base) ?? '';
        $clean = trim($clean, ". \t");

        return $clean !== '' ? $clean : $fallback;
    }
}
