<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Status;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketMessage;
use App\Models\TicketStatusHistory;
use App\Models\User;
use App\Models\UserType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TicketController extends Controller
{
    /**
     * Display a listing of all tickets with filters.
     */
    public function index(Request $request)
    {
        $query = Ticket::with(['service', 'category', 'status', 'user.userType', 'latestAssignment.staff', 'assignments.staff'])
            ->latest('created_at');

        // Filter by Status
        $status = $this->scalarStringInput($request, 'status');
        if ($status !== '') {
            $query->whereHas('status', fn($q) => $q->where('name', $status));
        }

        // Filter by Category
        $categoryId = $this->scalarStringInput($request, 'category_id');
        if ($categoryId !== '' && ctype_digit($categoryId)) {
            $query->where('category_id', (int) $categoryId);
        }

        // Filter by Assignment
        $assignment = $this->scalarStringInput($request, 'assignment');
        $staffId = $this->scalarStringInput($request, 'staff_id');
        if ($assignment === 'unassigned') {
            $query->unassigned();
        } elseif ($staffId !== '' && ctype_digit($staffId)) {
            $query->assignedTo((int) $staffId);
        }

        // Filter by Search (ticket_number, subject, pemohon nama/email)
        $search = $this->scalarStringInput($request, 'search');
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('ticket_number', 'like', "%{$search}%")
                  ->orWhere('subject', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('nama', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%")
                         ->orWhere('nomor_identitas', 'like', "%{$search}%");
                  });
            });
        }

        $tickets = $query->paginate(15)->withQueryString();
        $categories = Category::active()->orderBy('name')->get();
        $statuses = Status::ordered()->get();

        $staffUsers = User::whereHas('userType', fn($q) => $q->where('name', UserType::STAFF))
            ->active()
            ->orderBy('nama')
            ->get();

        return view('admin.tickets.index', compact('tickets', 'categories', 'statuses', 'staffUsers'));
    }

    /**
     * Ekspor laporan tiket Admin dalam format PDF atau CSV.
     */
    public function exportReport(Request $request, \App\Services\TicketReportExporter $exporter)
    {
        $formatInput = strtolower($this->scalarStringInput($request, 'format', 'pdf'));
        $format = in_array($formatInput, ['pdf', 'csv'], true) ? $formatInput : 'pdf';

        $query = Ticket::with(['service.category', 'category', 'status', 'user.userType', 'latestAssignment.staff', 'assignments.staff'])
            ->latest('created_at');

        $filterParts = [];

        $status = $this->scalarStringInput($request, 'status');
        if ($status !== '') {
            $query->whereHas('status', fn($q) => $q->where('name', $status));
            $filterParts[] = 'Status: ' . $status;
        }

        $categoryId = $this->scalarStringInput($request, 'category_id');
        if ($categoryId !== '' && ctype_digit($categoryId)) {
            $query->where('category_id', (int) $categoryId);
            $catName = Category::find((int) $categoryId)?->name;
            if ($catName) {
                $filterParts[] = 'Kategori: ' . $catName;
            }
        }

        $assignment = $this->scalarStringInput($request, 'assignment');
        $staffId = $this->scalarStringInput($request, 'staff_id');
        if ($assignment === 'unassigned') {
            $query->unassigned();
            $filterParts[] = 'Belum Ditugaskan';
        } elseif ($staffId !== '' && ctype_digit($staffId)) {
            $query->assignedTo((int) $staffId);
        }

        $search = $this->scalarStringInput($request, 'search');
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('ticket_number', 'like', "%{$search}%")
                  ->orWhere('subject', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('nama', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%")
                         ->orWhere('nomor_identitas', 'like', "%{$search}%");
                  });
            });
            $filterParts[] = 'Pencarian: ' . $search;
        }

        $tickets = $query->get();
        $user = auth()->user();

        return $exporter->export($tickets, $format, [
            'scope_slug' => 'Admin',
            'title' => 'LAPORAN SELURUH TIKET LAYANAN AKADEMIK (ADMIN)',
            'subtitle' => 'SIPALA — UIN Siber Syekh Nurjati Cirebon',
            'printed_by' => $user->nama . ' (' . ($user->userType?->label ?? 'Admin') . ')',
            'filter_info' => !empty($filterParts) ? implode(', ', $filterParts) : 'Semua Tiket',
        ]);
    }

    /**
     * Display ticket details, assignment history, timeline, and messages.
     */
    public function show(Ticket $ticket)
    {
        $ticket->load([
            'user.userType',
            'user.programStudy',
            'user.serviceUnit',
            'service.category',
            'status',
            'attachments.requirement',
            'fieldValues.serviceField',
            'assignments.staff',
            'assignments.assignedByUser',
            'statusHistories.changedByUser',
            'statusHistories.fromStatus',
            'statusHistories.toStatus',
            'messages.user.userType',
            'emailNotifications',
            'rating',
        ]);

        // Get all active staff, marked if they specialize in this ticket's service
        $staffTypeId = UserType::where('name', UserType::STAFF)->value('id');
        $staffMembers = User::where('user_type_id', $staffTypeId)
            ->active()
            ->with(['staffSpecialties'])
            ->withCount(['assignedTickets' => function ($q) {
                $q->whereHas('ticket.status', fn($sq) => $sq->where('is_terminal', false));
            }])
            ->get()
            ->map(function ($staff) use ($ticket) {
                $staff->is_specialist = $staff->staffSpecialties->contains('id', $ticket->service_id);
                return $staff;
            })
            // Sort specialists first, then by active workload (fewer tickets first)
            ->sortBy([
                ['is_specialist', 'desc'],
                ['assigned_tickets_count', 'asc'],
            ]);

        return view('admin.tickets.show', compact('ticket', 'staffMembers'));
    }

    /**
     * Verify ticket (DIAJUKAN -> DIVERIFIKASI).
     */
    public function verify(Request $request, Ticket $ticket)
    {
        $validated = $request->validate([
            'note' => 'nullable|string|max:1000',
        ]);

        $verifyNote = trim((string) ($validated['note'] ?? '')) ?: 'Tiket telah diverifikasi oleh Admin.';

        $transitionError = null;
        DB::transaction(function () use ($ticket, $verifyNote, &$transitionError) {
            $lockedTicket = Ticket::with('status')->whereKey($ticket->id)->lockForUpdate()->firstOrFail();

            if (!$lockedTicket->canTransitionTo(Status::DIVERIFIKASI)) {
                $statusLabel = $lockedTicket->status?->label ?? '-';
                $transitionError = "Tiket tidak dapat diverifikasi karena saat ini berstatus {$statusLabel}. Verifikasi hanya diperbolehkan untuk tiket berstatus DIAJUKAN.";
                return;
            }

            $diverifikasiStatus = Status::where('name', Status::DIVERIFIKASI)->firstOrFail();
            $oldStatusId = $lockedTicket->status_id;

            $lockedTicket->update(['status_id' => $diverifikasiStatus->id]);

            TicketStatusHistory::create([
                'ticket_id' => $lockedTicket->id,
                'from_status_id' => $oldStatusId,
                'to_status_id' => $diverifikasiStatus->id,
                'changed_by' => auth()->id(),
                'note' => $verifyNote,
            ]);

            ActivityLog::log(
                auth()->id(),
                ActivityLog::ACTION_VERIFY,
                ActivityLog::MODULE_TICKET,
                $lockedTicket->id,
                "Tiket {$lockedTicket->ticket_number} diverifikasi"
            );
        });

        if ($transitionError !== null) {
            return redirect()->route('admin.tickets.show', $ticket)->with('error', $transitionError);
        }

        $ticket->refresh()->load(['status', 'user']);

        // Kirim Notifikasi Email Otomatis (Status: DIVERIFIKASI)
        $emailSent = false;
        try {
            $notif = app(\App\Services\NotificationService::class)->sendTicketVerified($ticket, $verifyNote);
            $emailSent = $notif->status === \App\Models\EmailNotification::STATUS_SENT;
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim email verifikasi tiket', ['ticket_id' => $ticket->id, 'error' => $e->getMessage()]);
        }

        $emailTarget = $ticket->user?->email ?? '-';
        $msg = $emailSent
            ? "Tiket {$ticket->ticket_number} berhasil diverifikasi dan notifikasi email telah dikirimkan ke pemohon ({$emailTarget})."
            : "Tiket {$ticket->ticket_number} berhasil diverifikasi (notifikasi email tertunda/gagal dikirim ke {$emailTarget}).";

        return redirect()->route('admin.tickets.show', $ticket)->with('success', $msg);
    }

    /**
     * Reject ticket (wajib alasan penolakan).
     */
    public function reject(Request $request, Ticket $ticket)
    {
        $request->validate([
            'rejection_reason' => 'required|string|min:5|max:1000',
        ]);

        $reason = trim((string) $request->rejection_reason);
        $transitionError = null;

        DB::transaction(function () use ($ticket, $reason, &$transitionError) {
            $lockedTicket = Ticket::with('status')->whereKey($ticket->id)->lockForUpdate()->firstOrFail();

            if (!$lockedTicket->canTransitionTo(Status::DITOLAK)) {
                $statusLabel = $lockedTicket->status?->label ?? '-';
                $transitionError = "Tiket sudah berstatus akhir ({$statusLabel}) dan tidak dapat ditolak.";
                return;
            }

            $ditolakStatus = Status::where('name', Status::DITOLAK)->firstOrFail();
            $oldStatusId = $lockedTicket->status_id;

            $lockedTicket->update([
                'status_id' => $ditolakStatus->id,
                'rejection_reason' => $reason,
                'resolved_at' => now(),
            ]);

            TicketStatusHistory::create([
                'ticket_id' => $lockedTicket->id,
                'from_status_id' => $oldStatusId,
                'to_status_id' => $ditolakStatus->id,
                'changed_by' => auth()->id(),
                'note' => 'Tiket ditolak: ' . $reason,
            ]);

            ActivityLog::log(
                auth()->id(),
                ActivityLog::ACTION_REJECT,
                ActivityLog::MODULE_TICKET,
                $lockedTicket->id,
                "Tiket {$lockedTicket->ticket_number} ditolak: {$reason}"
            );
        });

        if ($transitionError !== null) {
            return redirect()->route('admin.tickets.show', $ticket)->with('error', $transitionError);
        }

        $ticket->refresh()->load(['status', 'user']);

        // Kirim Notifikasi Email ke Pemohon
        $emailSent = false;
        try {
            $notif = app(\App\Services\NotificationService::class)->sendTicketRejected($ticket, $reason);
            $emailSent = $notif->status === \App\Models\EmailNotification::STATUS_SENT;
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim email penolakan tiket', ['ticket_id' => $ticket->id, 'error' => $e->getMessage()]);
        }

        $emailTarget = $ticket->user?->email ?? '-';
        $msg = $emailSent
            ? "Tiket {$ticket->ticket_number} telah ditolak dan notifikasi email telah dikirimkan ke pemohon ({$emailTarget})."
            : "Tiket {$ticket->ticket_number} telah ditolak (notifikasi email tertunda/gagal dikirim ke {$emailTarget}).";

        return redirect()->route('admin.tickets.show', $ticket)->with('info', $msg);
    }

    /**
     * Assign ticket to one or more staff members (Admin Manager feature).
     */
    public function assign(Request $request, Ticket $ticket)
    {
        // Backward compatibility if single staff_id is sent
        $singleStaffId = $this->scalarStringInput($request, 'staff_id');
        if ($singleStaffId !== '' && !$request->has('staff_ids')) {
            $request->merge(['staff_ids' => [$singleStaffId]]);
        }

        $request->validate([
            'staff_ids' => 'required|array|min:1',
            'staff_ids.*' => 'integer|exists:users,id',
            'notes' => 'nullable|string|max:500',
        ], [
            'staff_ids.required' => 'Pilih minimal satu staf pelaksana.',
            'staff_ids.min' => 'Pilih minimal satu staf pelaksana.',
        ]);

        $staffIds = array_values(array_unique(array_map('intval', $request->staff_ids)));
        $staffMembers = User::whereIn('id', $staffIds)
            ->whereHas('userType', fn($q) => $q->where('name', UserType::STAFF))
            ->active()
            ->orderBy('nama')
            ->get();

        if ($staffMembers->isEmpty()) {
            return back()->with('error', 'Staf pelaksana yang dipilih tidak valid atau tidak aktif.');
        }

        $staffNames = $staffMembers->pluck('nama')->join(', ');
        $transitionError = null;
        $autoVerifyNote = null;

        DB::transaction(function () use ($request, $ticket, $staffMembers, $staffNames, &$transitionError, &$autoVerifyNote) {
            $lockedTicket = Ticket::with('status')->whereKey($ticket->id)->lockForUpdate()->firstOrFail();

            if ($lockedTicket->status?->is_terminal || in_array($lockedTicket->status?->name, [Status::SELESAI, Status::DITOLAK], true)) {
                $statusLabel = $lockedTicket->status?->label ?? '-';
                $transitionError = "Tiket sudah berstatus akhir ({$statusLabel}) dan tidak dapat ditugaskan ke staf.";
                return;
            }

            $now = now();

            // Sinkronisasi penugasan staf pada tiket ini (mendukung multi-staf)
            $lockedTicket->assignments()->delete();

            foreach ($staffMembers as $staff) {
                TicketAssignment::create([
                    'ticket_id' => $lockedTicket->id,
                    'staff_id' => $staff->id,
                    'assigned_by' => auth()->id(),
                    'notes' => $request->notes,
                    'assigned_at' => $now,
                ]);
            }

            // If status was DIAJUKAN, also automatically move to DIVERIFIKASI
            if ($lockedTicket->status?->name === Status::DIAJUKAN) {
                $diverifikasiStatus = Status::where('name', Status::DIVERIFIKASI)->first();
                if ($diverifikasiStatus) {
                    $oldStatusId = $lockedTicket->status_id;
                    $lockedTicket->update(['status_id' => $diverifikasiStatus->id]);

                    $autoVerifyNote = "Tiket diverifikasi dan ditugaskan ke staf: {$staffNames}";

                    TicketStatusHistory::create([
                        'ticket_id' => $lockedTicket->id,
                        'from_status_id' => $oldStatusId,
                        'to_status_id' => $diverifikasiStatus->id,
                        'changed_by' => auth()->id(),
                        'note' => $autoVerifyNote,
                    ]);
                }
            }

            ActivityLog::log(
                auth()->id(),
                ActivityLog::ACTION_ASSIGN,
                ActivityLog::MODULE_TICKET,
                $lockedTicket->id,
                "Tiket {$lockedTicket->ticket_number} ditugaskan kepada {$staffNames}"
            );
        });

        if ($transitionError !== null) {
            return redirect()->route('admin.tickets.show', $ticket)->with('error', $transitionError);
        }

        if ($autoVerifyNote !== null) {
            try {
                $ticket->refresh()->load(['status', 'user']);
                app(\App\Services\NotificationService::class)->sendTicketVerified($ticket, $autoVerifyNote);
            } catch (\Throwable $e) {
                Log::warning('Gagal mengirim email verifikasi saat assign', ['ticket_id' => $ticket->id, 'error' => $e->getMessage()]);
            }
        }

        return redirect()->route('admin.tickets.show', $ticket)
            ->with('success', "Tiket berhasil ditugaskan kepada {$staffMembers->count()} staf ({$staffNames}).");
    }

    /**
     * Send chat message in ticket (Admin/Manager).
     */
    public function storeMessage(Request $request, Ticket $ticket)
    {
        if ($ticket->status && $ticket->status->is_terminal) {
            return back()->with('error', 'Pesan tidak dapat dikirim karena tiket sudah berstatus akhir.');
        }

        $request->validate([
            'message' => 'required|string|max:50',
        ], [
            'message.required' => 'Pesan tidak boleh kosong.',
            'message.max' => 'Pesan tidak boleh lebih dari 50 karakter (termasuk huruf dan spasi).',
        ]);

        TicketMessage::create([
            'ticket_id' => $ticket->id,
            'user_id' => auth()->id(),
            'message' => trim($request->message),
        ]);

        return redirect()->route('admin.tickets.show', $ticket)
            ->with('success', 'Pesan terkirim.');
    }

    /**
     * Send rating reminder email for a completed ticket that has not been rated yet.
     */
    public function remindRating(Ticket $ticket)
    {
        if ($ticket->status?->name !== Status::SELESAI) {
            return back()->with('error', 'Pengingat rating hanya dapat dikirim untuk tiket yang sudah berstatus SELESAI.');
        }

        if ($ticket->rating()->exists()) {
            return back()->with('info', 'Pemohon sudah memberikan penilaian (rating) pada tiket ini.');
        }

        $notif = app(\App\Services\NotificationService::class)->sendRatingReminder($ticket);

        if ($notif->status === \App\Models\EmailNotification::STATUS_SENT) {
            $emailTarget = $ticket->user?->email ?? '-';
            return back()->with('success', "Email pengingat penilaian (rating) berhasil dikirimkan ke {$emailTarget}.");
        }

        return back()->with('error', 'Gagal mengirim email pengingat rating karena kendala koneksi server email. Detail teknis telah dicatat di log sistem.');
    }
}
