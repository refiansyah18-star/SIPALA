<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Ticket extends Model
{
    protected $fillable = [
        'ticket_number',
        'user_id',
        'service_id',
        'category_id',
        'program_study_id',
        'unit_id',
        'status_id',
        'subject',
        'description',
        'sla_duration',
        'sla_unit',
        'deadline',
        'rejection_reason',
        'resolution_note',
        'resolved_at',
    ];

    protected $casts = [
        'deadline' => 'datetime',
        'resolved_at' => 'datetime',
        'sla_duration' => 'integer',
    ];

    // =============================================
    // RELATIONSHIPS
    // =============================================

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function programStudy(): BelongsTo
    {
        return $this->belongsTo(ProgramStudy::class);
    }

    public function serviceUnit(): BelongsTo
    {
        return $this->belongsTo(ServiceUnit::class, 'unit_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class);
    }

    public function fieldValues(): HasMany
    {
        return $this->hasMany(TicketFieldValue::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TicketAssignment::class);
    }

    public function latestAssignment(): HasOne
    {
        return $this->hasOne(TicketAssignment::class)->latestOfMany('assigned_at');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(TicketStatusHistory::class)->orderBy('created_at');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(TicketMessage::class)->orderBy('created_at');
    }

    public function emailNotifications(): HasMany
    {
        return $this->hasMany(EmailNotification::class);
    }

    public function rating(): HasOne
    {
        return $this->hasOne(TicketRating::class);
    }

    // =============================================
    // SCOPES
    // =============================================

    public function scopeByUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeByStatus($query, string $statusName)
    {
        return $query->whereHas('status', fn($q) => $q->where('name', $statusName));
    }

    public function scopeOverdue($query)
    {
        return $query->where('deadline', '<', now())
                     ->whereHas('status', fn($q) => $q->where('is_terminal', false));
    }

    public function scopeNearDeadline($query, int $hours = 24)
    {
        return $query->whereBetween('deadline', [now(), now()->addHours($hours)])
                     ->whereHas('status', fn($q) => $q->where('is_terminal', false));
    }

    public function scopeAssignedTo($query, int $staffId)
    {
        return $query->whereHas('assignments', fn($q) => $q->where('staff_id', $staffId));
    }

    public function scopeUnassigned($query)
    {
        return $query->doesntHave('assignments');
    }

    // =============================================
    // ACCESSORS
    // =============================================

    /**
     * Get SLA status: NORMAL, NEAR_DEADLINE, OVERDUE.
     */
    public function getSlaStatusAttribute(): string
    {
        if ($this->status && $this->status->is_terminal) {
            return 'COMPLETED';
        }

        if (!$this->deadline) {
            return 'NORMAL';
        }

        $now = Carbon::now();

        if ($now->greaterThan($this->deadline)) {
            return 'OVERDUE';
        }

        if ($now->diffInHours($this->deadline) <= 24) {
            return 'NEAR_DEADLINE';
        }

        return 'NORMAL';
    }

    /**
     * Check if chat is open (ticket not in terminal status).
     */
    public function getIsChatOpenAttribute(): bool
    {
        return $this->status && !$this->status->is_terminal;
    }

    // =============================================
    // STATIC HELPERS
    // =============================================

    /**
     * Generate unique ticket number.
     * Format: SIPALA-YYYY-NNNNNN
     */
    public static function generateTicketNumber(): string
    {
        $prefix = config('sipala.ticket_prefix', 'SIPALA');
        $year = date('Y');

        $query = static::where('ticket_number', 'like', "{$prefix}-{$year}-%")
            ->orderByRaw('LENGTH(ticket_number) DESC, ticket_number DESC');

        if (\Illuminate\Support\Facades\DB::transactionLevel() > 0) {
            $query->lockForUpdate();
        }

        $lastTicket = $query->first();

        if ($lastTicket && preg_match('/-(\d+)$/', (string) $lastTicket->ticket_number, $m)) {
            $nextNumber = ((int) $m[1]) + 1;
        } else {
            $nextNumber = 1;
        }

        return sprintf('%s-%s-%06d', $prefix, $year, $nextNumber);
    }

    /**
     * Calculate deadline based on service SLA.
     */
    public static function calculateDeadline(int $duration, string $unit): Carbon
    {
        $now = Carbon::now();

        return match ($unit) {
            'jam' => $now->addHours($duration),
            'hari' => $now->addDays($duration),
            'hari_kerja' => static::addBusinessDays($now, $duration),
            default => $now->addDays($duration),
        };
    }

    /**
     * Add business days (skip Saturday & Sunday).
     */
    private static function addBusinessDays(Carbon $date, int $days): Carbon
    {
        $result = $date->copy();
        $added = 0;

        while ($added < $days) {
            $result->addDay();
            if (!$result->isWeekend()) {
                $added++;
            }
        }

        return $result;
    }

    /**
     * Memeriksa apakah status tiket dapat dialihkan ke status target (State Machine Enforcer).
     */
    public function canTransitionTo(string $targetStatusName): bool
    {
        $current = $this->status ? $this->status->name : null;

        // Tiket yang sudah berstatus akhir (SELESAI / DITOLAK) tidak dapat dipindahkan lagi
        if (in_array($current, [Status::SELESAI, Status::DITOLAK], true) || ($this->status && $this->status->is_terminal)) {
            return false;
        }

        return match ($targetStatusName) {
            // DIAJUKAN -> DIVERIFIKASI
            Status::DIVERIFIKASI => ($current === Status::DIAJUKAN),

            // DIVERIFIKASI -> DIPROSES (atau perpanjangan pengerjaan saat sudah DIPROSES)
            Status::DIPROSES => in_array($current, [Status::DIVERIFIKASI, Status::DIPROSES], true),

            // DIPROSES -> SELESAI (wajib melalui tahap pengerjaan terlebih dahulu)
            Status::SELESAI => ($current === Status::DIPROSES),

            // DIAJUKAN / DIVERIFIKASI / DIPROSES -> DITOLAK
            Status::DITOLAK => in_array($current, [Status::DIAJUKAN, Status::DIVERIFIKASI, Status::DIPROSES], true),

            default => false,
        };
    }

    /**
     * Susun data pelacakan progres tiket (Stepper 4 tahap, informasi SLA, dan timeline riwayat update).
     *
     * @param  bool  $includePrivateNotes  True jika ditampilkan di dashboard pemilik tiket / pengelola
     */
    public function getTrackingData(bool $includePrivateNotes = false): array
    {
        $this->loadMissing([
            'service.category',
            'category',
            'status',
            'user.userType',
            'statusHistories.toStatus',
            'statusHistories.fromStatus',
            'statusHistories.changedByUser',
            'assignments.staff',
        ]);

        $currentStatus = $this->status?->name ?? Status::DIAJUKAN;
        $histories = $this->statusHistories->sortBy('created_at')->values();

        $findTime = function (string $statusName) use ($histories): ?Carbon {
            $match = $histories->filter(fn ($h) => $h->toStatus?->name === $statusName)->last();
            return $match?->created_at;
        };

        $timeDiajukan     = $findTime(Status::DIAJUKAN) ?? $this->created_at;
        $timeDiverifikasi = $findTime(Status::DIVERIFIKASI);
        $timeDiproses     = $findTime(Status::DIPROSES);
        $timeSelesai      = $findTime(Status::SELESAI) ?? ($currentStatus === Status::SELESAI ? ($this->resolved_at ?? $this->updated_at) : null);
        $timeDitolak      = $findTime(Status::DITOLAK) ?? ($currentStatus === Status::DITOLAK ? ($this->resolved_at ?? $this->updated_at) : null);

        $fmtTime = fn (?Carbon $dt) => $dt ? $dt->translatedFormat('d M Y, H:i') . ' WIB' : null;

        if ($currentStatus === Status::DITOLAK) {
            $steps = [
                [
                    'key'   => Status::DIAJUKAN,
                    'label' => 'Diajukan',
                    'desc'  => 'Tiket diterima sistem',
                    'icon'  => 'fa-file-circle-plus',
                    'state' => 'done',
                    'time'  => $fmtTime($timeDiajukan),
                ],
                [
                    'key'   => Status::DIVERIFIKASI,
                    'label' => 'Diverifikasi',
                    'desc'  => $timeDiverifikasi ? 'Telah diperiksa Admin' : 'Verifikasi berkas',
                    'icon'  => 'fa-user-check',
                    'state' => $timeDiverifikasi ? 'done' : 'skipped',
                    'time'  => $fmtTime($timeDiverifikasi),
                ],
                [
                    'key'   => Status::DIPROSES,
                    'label' => 'Diproses',
                    'desc'  => $timeDiproses ? 'Sempat diproses staf' : 'Tidak dilanjutkan',
                    'icon'  => 'fa-gears',
                    'state' => $timeDiproses ? 'done' : 'skipped',
                    'time'  => $fmtTime($timeDiproses),
                ],
                [
                    'key'   => Status::DITOLAK,
                    'label' => 'Ditolak',
                    'desc'  => 'Pengajuan tidak disetujui',
                    'icon'  => 'fa-circle-xmark',
                    'state' => 'rejected',
                    'time'  => $fmtTime($timeDitolak),
                ],
            ];
        } else {
            $rankMap = [
                Status::DIAJUKAN     => 1,
                Status::DIVERIFIKASI => 2,
                Status::DIPROSES     => 3,
                Status::SELESAI      => 4,
            ];
            $currentRank = $rankMap[$currentStatus] ?? 1;

            $stepState = function (int $stepRank) use ($currentRank, $currentStatus): string {
                if ($currentStatus === Status::SELESAI) {
                    return 'done';
                }
                if ($stepRank < $currentRank) {
                    return 'done';
                }
                if ($stepRank === $currentRank) {
                    return 'active';
                }
                return 'pending';
            };

            $steps = [
                [
                    'key'   => Status::DIAJUKAN,
                    'label' => 'Diajukan',
                    'desc'  => 'Tiket masuk ke sistem',
                    'icon'  => 'fa-file-circle-plus',
                    'state' => $stepState(1),
                    'time'  => $fmtTime($timeDiajukan),
                ],
                [
                    'key'   => Status::DIVERIFIKASI,
                    'label' => 'Diverifikasi',
                    'desc'  => 'Pemeriksaan berkas oleh Admin',
                    'icon'  => 'fa-user-check',
                    'state' => $stepState(2),
                    'time'  => $currentRank >= 2 ? $fmtTime($timeDiverifikasi ?? $timeDiproses ?? $timeDiajukan) : null,
                ],
                [
                    'key'   => Status::DIPROSES,
                    'label' => 'Diproses',
                    'desc'  => 'Ditangani Staf Pelaksana',
                    'icon'  => 'fa-gears',
                    'state' => $stepState(3),
                    'time'  => $currentRank >= 3 ? $fmtTime($timeDiproses ?? $timeSelesai ?? $this->updated_at) : null,
                ],
                [
                    'key'   => Status::SELESAI,
                    'label' => 'Selesai',
                    'desc'  => 'Layanan selesai ditangani',
                    'icon'  => 'fa-circle-check',
                    'state' => $stepState(4),
                    'time'  => $currentRank >= 4 ? $fmtTime($timeSelesai) : null,
                ],
            ];
        }

        // Susun riwayat timeline perubahan status
        $publicNoteFor = fn (string $stName) => match ($stName) {
            Status::DIAJUKAN     => 'Tiket pengaduan berhasil diajukan dan tercatat di sistem SIPALA.',
            Status::DIVERIFIKASI => 'Berkas pengajuan telah diverifikasi oleh Admin SIPALA dan diteruskan ke staf.',
            Status::DIPROSES     => 'Tiket sedang dalam proses pengerjaan oleh Staf Pelaksana.',
            Status::SELESAI      => 'Penanganan tiket layanan akademik telah dinyatakan selesai.',
            Status::DITOLAK      => 'Pengajuan tiket ditolak karena belum memenuhi ketentuan/persyaratan.',
            default              => 'Status tiket diperbarui.',
        };

        $publicActorFor = fn (string $stName) => match ($stName) {
            Status::DIAJUKAN     => 'Pemohon Layanan',
            Status::DIVERIFIKASI => 'Admin SIPALA',
            Status::DIPROSES     => 'Staf Pelaksana',
            Status::SELESAI      => 'Staf Pelaksana',
            Status::DITOLAK      => 'Admin SIPALA',
            default              => 'Sistem SIPALA',
        };

        $timeline = [];
        if ($histories->isNotEmpty()) {
            foreach ($histories->sortByDesc('created_at') as $h) {
                $stName = $h->toStatus?->name ?? Status::DIAJUKAN;
                $stLabel = $h->toStatus?->label ?? 'Diajukan';
                $timeline[] = [
                    'status_name'  => $stName,
                    'status_label' => $stLabel,
                    'note'         => $includePrivateNotes ? ($h->note ?: $publicNoteFor($stName)) : $publicNoteFor($stName),
                    'actor'        => $includePrivateNotes ? ($h->changedByUser?->nama ?? $publicActorFor($stName)) : $publicActorFor($stName),
                    'time'         => $h->created_at ? $h->created_at->translatedFormat('d M Y, H:i') . ' WIB' : '—',
                    'diff'         => $h->created_at ? $h->created_at->diffForHumans() : '',
                ];
            }
        } else {
            // Fallback jika tiket demo belum memiliki baris di ticket_status_histories
            $fallbackLastTime = $this->resolved_at ?? $this->updated_at ?? $this->created_at;
            if ($currentStatus !== Status::DIAJUKAN) {
                $timeline[] = [
                    'status_name'  => $currentStatus,
                    'status_label' => $this->status?->label ?? $currentStatus,
                    'note'         => $includePrivateNotes
                        ? ($this->resolution_note ?: $this->rejection_reason ?: $publicNoteFor($currentStatus))
                        : $publicNoteFor($currentStatus),
                    'actor'        => $publicActorFor($currentStatus),
                    'time'         => $fallbackLastTime ? $fallbackLastTime->translatedFormat('d M Y, H:i') . ' WIB' : '—',
                    'diff'         => $fallbackLastTime ? $fallbackLastTime->diffForHumans() : '',
                ];
            }
            $timeline[] = [
                'status_name'  => Status::DIAJUKAN,
                'status_label' => 'Diajukan',
                'note'         => $publicNoteFor(Status::DIAJUKAN),
                'actor'        => $includePrivateNotes ? ($this->user?->nama ?? 'Pemohon') : 'Pemohon Layanan',
                'time'         => $this->created_at ? $this->created_at->translatedFormat('d M Y, H:i') . ' WIB' : '—',
                'diff'         => $this->created_at ? $this->created_at->diffForHumans() : '',
            ];
        }

        $unitLabels = [
            'jam'        => 'jam',
            'hari'       => 'hari',
            'hari_kerja' => 'hari kerja',
        ];
        $slaUnitLabel = $unitLabels[$this->sla_unit] ?? $this->sla_unit;
        $slaStatus = $this->sla_status;

        $slaBadgeLabel = match ($slaStatus) {
            'COMPLETED'     => $currentStatus === Status::DITOLAK ? 'Tiket Ditolak' : 'Selesai Ditangani',
            'OVERDUE'       => 'Melewati Target SLA',
            'NEAR_DEADLINE' => 'Mendekati Batas SLA (< 24 Jam)',
            default         => 'Dalam Target SLA',
        };

        $staffNames = $this->assignments
            ->map(fn ($a) => $a->staff?->nama)
            ->filter()
            ->unique()
            ->values();

        $lastTouchAt = $this->resolved_at ?? $this->updated_at ?? $this->created_at;

        return [
            'ticket'             => $this,
            'ticket_number'      => $this->ticket_number,
            'subject'            => $this->subject,
            'service_name'       => $this->service?->name ?? 'Layanan Akademik',
            'category_name'      => $this->category?->name ?? $this->service?->category?->name ?? 'Kategori Layanan',
            'status_name'        => $currentStatus,
            'status_label'       => $this->status?->label ?? 'Diajukan',
            'created_at_fmt'     => $this->created_at ? $this->created_at->translatedFormat('d M Y, H:i') . ' WIB' : '—',
            'updated_at_fmt'     => $lastTouchAt ? $lastTouchAt->translatedFormat('d M Y, H:i') . ' WIB' : '—',
            'deadline_fmt'       => $this->deadline ? $this->deadline->translatedFormat('d M Y, H:i') . ' WIB' : '—',
            'sla_target_text'    => "{$this->sla_duration} {$slaUnitLabel}",
            'sla_status'         => $slaStatus,
            'sla_badge_label'    => $slaBadgeLabel,
            'staff_names'        => $staffNames->isNotEmpty() ? $staffNames->join(', ') : 'Menunggu penugasan staf',
            'staff_count'        => $staffNames->count(),
            'steps'              => $steps,
            'timeline'           => $timeline,
        ];
    }
}
