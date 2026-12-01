<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AlumniRegistration;
use App\Models\Category;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\Status;
use App\Models\UserType;

class DashboardController extends Controller
{
    /**
     * Route users to their appropriate dashboard based on role.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        // Fallback AJAX aman (jika route cache lama aktif di server produksi saat overwrite file)
        if ($request->boolean('complete_tour') && $request->ajax()) {
            $headerToken = (string) $request->header('X-CSRF-TOKEN', '');
            $sessionToken = (string) $request->session()->token();
            if ($headerToken !== '' && $sessionToken !== '' && hash_equals($sessionToken, $headerToken)) {
                $pageKey = $this->sanitizeTourPageKey($request->query('page', 'dashboard'));
                $muteAll = $request->boolean('mute_all');
                $state = $this->markUserTourSeen($user->id, $pageKey, $muteAll);

                if ($pageKey === 'dashboard' || $muteAll) {
                    $request->session()->forget('trigger_initial_tour');
                }

                return response()->json([
                    'status' => 'ok',
                    'page' => $pageKey,
                    'mute_all' => $state['mute_all'],
                ]);
            }

            return response()->json(['message' => 'Invalid CSRF token.'], 419);
        }

        return match ($user->userType?->name) {
            UserType::SUPER_ADMIN => $this->adminDashboard($user),
            UserType::ADMIN => $this->adminDashboard($user),
            UserType::STAFF => $this->staffDashboard($user),
            default => $this->userDashboard($user),
        };
    }

    /**
     * Tandai bahwa pengguna telah melihat/menyelesaikan panduan pada suatu halaman (App Tour).
     */
    public function completeTour(Request $request)
    {
        $pageKey = $this->sanitizeTourPageKey($request->input('page', 'dashboard'));
        $muteAll = $request->boolean('mute_all');
        $state = ['mute_all' => $muteAll, 'pages' => [$pageKey]];

        $user = $request->user();
        if ($user) {
            $state = $this->markUserTourSeen($user->id, $pageKey, $muteAll);
        }

        if ($pageKey === 'dashboard' || $muteAll) {
            $request->session()->forget('trigger_initial_tour');
        }

        return response()->json([
            'status' => 'ok',
            'page' => $pageKey,
            'mute_all' => $state['mute_all'],
        ]);
    }

    /**
     * Normalisasi kunci rute/halaman untuk penanda App Tour.
     */
    private function sanitizeTourPageKey(mixed $rawPage): string
    {
        $clean = is_scalar($rawPage) ? preg_replace('/[^a-zA-Z0-9._-]/', '', (string) $rawPage) : '';
        $clean = substr((string) $clean, 0, 80);

        return $clean !== '' ? $clean : 'dashboard';
    }

    /**
     * Simpan progres App Tour per halaman pada tabel settings yang sudah ada (tanpa migrasi DB baru).
     *
     * @return array{mute_all: bool, pages: list<string>}
     */
    private function markUserTourSeen(int $userId, string $pageKey = 'dashboard', bool $muteAll = false): array
    {
        $state = [
            'mute_all' => false,
            'pages' => [],
        ];

        try {
            $existingRaw = Setting::getValue('tour_state_user_' . $userId);
            if (is_string($existingRaw) && $existingRaw !== '') {
                $decoded = json_decode($existingRaw, true);
                if (is_array($decoded)) {
                    $state['mute_all'] = !empty($decoded['mute_all']);
                    if (is_array($decoded['pages'] ?? null)) {
                        $state['pages'] = array_values(array_unique(array_filter(
                            array_map('strval', $decoded['pages']),
                            fn (string $v): bool => $v !== ''
                        )));
                    }
                }
            } elseif (Setting::getValue('tour_seen_user_' . $userId)) {
                $state['pages'][] = 'dashboard';
            }

            if ($pageKey !== '' && !in_array($pageKey, $state['pages'], true)) {
                $state['pages'][] = $pageKey;
            }
            if (count($state['pages']) > 60) {
                $state['pages'] = array_slice($state['pages'], -60);
            }
            if ($muteAll) {
                $state['mute_all'] = true;
            }

            Setting::setValue(
                'tour_state_user_' . $userId,
                (string) json_encode($state, JSON_UNESCAPED_SLASHES)
            );
        } catch (\Throwable $e) {
            // Abaikan bila penyimpanan gagal agar tidak mengganggu alur utama pengguna
        }

        return $state;
    }

    /**
     * User Dashboard (Mahasiswa, Alumni, Dosen/Pegawai).
     * PRD Section 34.
     */
    private function userDashboard($user)
    {
        $tickets = Ticket::byUser($user->id)
            ->with(['service', 'status'])
            ->latest()
            ->get();

        $stats = [
            'total' => $tickets->count(),
            'diajukan' => $tickets->filter(fn($t) => $t->status?->name === Status::DIAJUKAN)->count(),
            'diproses' => $tickets->filter(fn($t) => in_array($t->status?->name, [Status::DIVERIFIKASI, Status::DIPROSES], true))->count(),
            'selesai' => $tickets->filter(fn($t) => $t->status?->name === Status::SELESAI)->count(),
            'ditolak' => $tickets->filter(fn($t) => $t->status?->name === Status::DITOLAK)->count(),
        ];

        return view('dashboard.user', compact('user', 'tickets', 'stats'));
    }

    /**
     * Admin Dashboard.
     * PRD Section 35.
     */
    private function adminDashboard($user)
    {
        $allTickets = Ticket::with(['service', 'status', 'user.userType', 'latestAssignment.staff', 'assignments.staff'])
            ->latest()
            ->get();

        $stats = [
            'total' => $allTickets->count(),
            'baru' => $allTickets->filter(fn($t) => $t->status?->name === Status::DIAJUKAN)->count(),
            'diverifikasi' => $allTickets->filter(fn($t) => $t->status?->name === Status::DIVERIFIKASI)->count(),
            'diproses' => $allTickets->filter(fn($t) => $t->status?->name === Status::DIPROSES)->count(),
            'selesai' => $allTickets->filter(fn($t) => $t->status?->name === Status::SELESAI)->count(),
            'ditolak' => $allTickets->filter(fn($t) => $t->status?->name === Status::DITOLAK)->count(),
            'overdue' => $allTickets->filter(fn($t) => $t->sla_status === 'OVERDUE')->count(),
            'near_deadline' => $allTickets->filter(fn($t) => $t->sla_status === 'NEAR_DEADLINE')->count(),
            'unassigned' => $allTickets->filter(fn($t) => !$t->latestAssignment && !$t->status?->is_terminal && $t->status?->name !== Status::DIAJUKAN)->count(),
            'pending_alumni' => AlumniRegistration::pending()->count(),
        ];

        $recentTickets = $allTickets->take(10);

        $statusChart = [
            ['label' => 'Diajukan',     'count' => $stats['baru'],         'color' => '#D29A1E'],
            ['label' => 'Diverifikasi', 'count' => $stats['diverifikasi'], 'color' => '#7C3AED'],
            ['label' => 'Diproses',     'count' => $stats['diproses'],     'color' => '#3B7DD8'],
            ['label' => 'Selesai',      'count' => $stats['selesai'],      'color' => '#1E9E63'],
            ['label' => 'Ditolak',      'count' => $stats['ditolak'],      'color' => '#D8463B'],
        ];

        $palette = ['#0A5E3D', '#1E9E63', '#3B7DD8', '#D29A1E', '#7C3AED', '#0D9488'];
        $categoryChart = Category::active()
            ->withCount('tickets')
            ->orderByDesc('tickets_count')
            ->orderBy('sort_order')
            ->take(6)
            ->get()
            ->values()
            ->map(fn ($cat, $idx) => [
                'label' => $cat->name,
                'short_label' => \Illuminate\Support\Str::limit($cat->name, 14),
                'count' => (int) $cat->tickets_count,
                'color' => $palette[$idx % count($palette)],
            ])
            ->all();

        return view('dashboard.admin', compact('user', 'stats', 'recentTickets', 'statusChart', 'categoryChart'));
    }

    /**
     * Staff Dashboard.
     * PRD Section 36.
     */
    private function staffDashboard($user)
    {
        $assignedTickets = Ticket::assignedTo($user->id)
            ->with(['service.category', 'category', 'status', 'user'])
            ->latest()
            ->get();

        $diajukanCount = $assignedTickets->filter(fn($t) => $t->status?->name === Status::DIAJUKAN)->count();
        $diverifikasiCount = $assignedTickets->filter(fn($t) => $t->status?->name === Status::DIVERIFIKASI)->count();
        $ditolakCount = $assignedTickets->filter(fn($t) => $t->status?->name === Status::DITOLAK)->count();

        $stats = [
            'total' => $assignedTickets->count(),
            'belum_diproses' => $diajukanCount + $diverifikasiCount,
            'diproses' => $assignedTickets->filter(fn($t) => $t->status?->name === Status::DIPROSES)->count(),
            'near_deadline' => $assignedTickets->filter(fn($t) => $t->sla_status === 'NEAR_DEADLINE')->count(),
            'selesai' => $assignedTickets->filter(fn($t) => $t->status?->name === Status::SELESAI)->count(),
            'ditolak' => $ditolakCount,
        ];

        $statusChart = [
            ['label' => 'Diajukan',     'short_label' => 'Diajukan',     'count' => $diajukanCount,     'color' => '#D29A1E'],
            ['label' => 'Diverifikasi', 'short_label' => 'Diverifikasi', 'count' => $diverifikasiCount, 'color' => '#7C3AED'],
            ['label' => 'Diproses',     'short_label' => 'Diproses',     'count' => $stats['diproses'], 'color' => '#3B7DD8'],
            ['label' => 'Selesai',      'short_label' => 'Selesai',      'count' => $stats['selesai'],  'color' => '#1E9E63'],
            ['label' => 'Ditolak',      'short_label' => 'Ditolak',      'count' => $stats['ditolak'],  'color' => '#D8463B'],
        ];

        $palette = ['#0A5E3D', '#1E9E63', '#3B7DD8', '#D29A1E', '#7C3AED', '#0D9488'];
        $groupedByCategory = $assignedTickets->groupBy(fn ($t) => $t->category_id ?: ($t->service?->category_id ?? 0))
            ->map(function ($items) {
                $first = $items->first();
                $catName = $first?->category?->name ?? $first?->service?->category?->name ?? 'Kategori Lainnya';
                return [
                    'label' => $catName,
                    'short_label' => \Illuminate\Support\Str::limit($catName, 18),
                    'count' => $items->count(),
                ];
            })
            ->sortByDesc('count')
            ->values()
            ->take(6);

        if ($groupedByCategory->isEmpty()) {
            $groupedByCategory = Category::active()
                ->orderBy('sort_order')
                ->take(5)
                ->get()
                ->map(fn ($cat) => [
                    'label' => $cat->name,
                    'short_label' => \Illuminate\Support\Str::limit($cat->name, 18),
                    'count' => 0,
                ])->values();
        }

        $categoryChart = $groupedByCategory->map(fn ($item, $idx) => array_merge($item, [
            'color' => $palette[$idx % count($palette)],
        ]))->all();

        return view('dashboard.staff', compact('user', 'assignedTickets', 'stats', 'statusChart', 'categoryChart'));
    }
}
