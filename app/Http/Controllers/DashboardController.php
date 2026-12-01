<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AlumniRegistration;
use App\Models\Category;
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

        return match ($user->userType?->name) {
            UserType::SUPER_ADMIN => $this->adminDashboard($user),
            UserType::ADMIN => $this->adminDashboard($user),
            UserType::STAFF => $this->staffDashboard($user),
            default => $this->userDashboard($user),
        };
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
