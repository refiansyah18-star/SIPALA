<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    /**
     * Display activity log history.
     */
    public function index(Request $request)
    {
        $query = ActivityLog::with('user.userType')->latest('created_at');

        $action = $this->scalarStringInput($request, 'action');
        if ($action !== '') {
            $query->where('action', $action);
        }

        $module = $this->scalarStringInput($request, 'module');
        if ($module !== '') {
            $query->where('module', $module);
        }

        $search = $this->scalarStringInput($request, 'search');
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                  ->orWhere('ip_address', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('nama', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        $logs = $query->paginate(20)->withQueryString();

        return view('admin.activity_logs.index', compact('logs'));
    }
}
