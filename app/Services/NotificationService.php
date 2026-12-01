<?php

namespace App\Services;

use App\Mail\AlumniPasswordResetMail;
use App\Mail\AlumniRegistrationApprovedMail;
use App\Mail\AlumniRegistrationRejectedMail;
use App\Mail\AlumniRegistrationSubmittedMail;
use App\Mail\TicketCompletedMail;
use App\Mail\TicketProcessedMail;
use App\Mail\TicketRatingReminderMail;
use App\Mail\TicketRejectedMail;
use App\Mail\TicketSubmittedMail;
use App\Mail\TicketVerifiedMail;
use App\Models\AlumniRegistration;
use App\Models\EmailNotification;
use App\Models\Status;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class NotificationService
{
    /**
     * Send email notification when ticket is initially submitted (DIAJUKAN).
     */
    public function sendTicketSubmitted(Ticket $ticket): EmailNotification
    {
        $ticket->loadMissing(['user.programStudy', 'service', 'category', 'programStudy']);

        return $this->dispatchTicketEmail(
            ticket: $ticket,
            type: EmailNotification::TYPE_SUBMITTED,
            subject: "Tiket: {$ticket->ticket_number} berhasil diajukan",
            body: "Tiket pengaduan layanan akademik Anda ({$ticket->subject}) berhasil diajukan dan sedang menunggu verifikasi.",
            mailableFactory: fn () => new TicketSubmittedMail($ticket),
            logContext: 'pengajuan tiket'
        );
    }

    /**
     * Send email notification when ticket is verified (DIVERIFIKASI).
     */
    public function sendTicketVerified(Ticket $ticket, ?string $note = null): EmailNotification
    {
        $ticket->loadMissing(['user.programStudy', 'service', 'category', 'programStudy']);
        $noteText = $note ?: 'Tiket pengajuan layanan akademik Anda telah diverifikasi oleh Admin SIPALA dan diteruskan ke petugas pelaksana.';

        return $this->dispatchTicketEmail(
            ticket: $ticket,
            type: EmailNotification::TYPE_VERIFIED,
            subject: "Tiket: {$ticket->ticket_number} telah diverifikasi",
            body: $noteText,
            mailableFactory: fn () => new TicketVerifiedMail($ticket, $noteText),
            logContext: 'verifikasi tiket'
        );
    }

    /**
     * Send email notification when ticket is being processed by staff (DIPROSES).
     */
    public function sendTicketProcessed(Ticket $ticket, ?string $note = null): EmailNotification
    {
        $ticket->loadMissing(['user.programStudy', 'service', 'category', 'programStudy']);
        $noteText = $note ?: 'Staf pelaksana SIPALA sedang memproses pengajuan/pengaduan layanan akademik Anda.';

        return $this->dispatchTicketEmail(
            ticket: $ticket,
            type: EmailNotification::TYPE_PROCESSED,
            subject: "Tiket: {$ticket->ticket_number} sedang diproses",
            body: $noteText,
            mailableFactory: fn () => new TicketProcessedMail($ticket, $noteText),
            logContext: 'pengerjaan tiket'
        );
    }

    /**
     * Send email notification when ticket is rejected (DITOLAK).
     */
    public function sendTicketRejected(Ticket $ticket, string $reason): EmailNotification
    {
        $ticket->loadMissing(['user.programStudy', 'service', 'category', 'programStudy']);

        return $this->dispatchTicketEmail(
            ticket: $ticket,
            type: EmailNotification::TYPE_REJECTED,
            subject: "Tiket: {$ticket->ticket_number} ditolak",
            body: $reason,
            mailableFactory: fn () => new TicketRejectedMail($ticket, $reason),
            logContext: 'penolakan tiket'
        );
    }

    /**
     * Send email notification when ticket is completed (SELESAI).
     */
    public function sendTicketCompleted(Ticket $ticket, string $resolutionNote): EmailNotification
    {
        $ticket->loadMissing(['user.programStudy', 'service', 'category', 'programStudy']);

        return $this->dispatchTicketEmail(
            ticket: $ticket,
            type: EmailNotification::TYPE_COMPLETED,
            subject: "Tiket: {$ticket->ticket_number} selesai",
            body: $resolutionNote,
            mailableFactory: fn () => new TicketCompletedMail($ticket, $resolutionNote),
            logContext: 'penyelesaian tiket'
        );
    }

    /**
     * Send email reminder to user to rate a completed ticket.
     */
    public function sendRatingReminder(Ticket $ticket): EmailNotification
    {
        $ticket->loadMissing(['user.programStudy', 'service', 'category', 'programStudy']);

        return $this->dispatchTicketEmail(
            ticket: $ticket,
            type: EmailNotification::TYPE_RATING_REMINDER,
            subject: "Pengingat Penilaian Layanan Tiket: {$ticket->ticket_number}",
            body: "Pengingat untuk memberikan penilaian (rating) kepuasan layanan pada tiket {$ticket->ticket_number} ({$ticket->subject}).",
            mailableFactory: fn () => new TicketRatingReminderMail($ticket),
            logContext: 'pengingat rating tiket'
        );
    }

    /**
     * Helper terpadu pengiriman email tiket dengan guard user/email serta sanitasi log error UTF-8.
     */
    protected function dispatchTicketEmail(
        Ticket $ticket,
        string $type,
        string $subject,
        string $body,
        callable $mailableFactory,
        string $logContext
    ): EmailNotification {
        $user = $ticket->user;
        if (!$user || empty($user->email)) {
            Log::warning("Melewati email {$logContext} {$ticket->ticket_number}: pemohon atau email tidak tersedia.");

            return new EmailNotification([
                'ticket_id' => $ticket->id,
                'user_id' => $user?->id,
                'type' => $type,
                'subject' => $subject,
                'body' => $body,
                'status' => EmailNotification::STATUS_FAILED,
                'error_message' => 'Pemohon atau alamat email tidak tersedia.',
            ]);
        }

        $notification = EmailNotification::create([
            'ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'recipient_email' => $user->email,
            'type' => $type,
            'subject' => $subject,
            'body' => $body,
            'status' => EmailNotification::STATUS_PENDING,
        ]);

        try {
            Mail::to($user->email)->send($mailableFactory());

            $notification->update([
                'status' => EmailNotification::STATUS_SENT,
                'sent_at' => now(),
            ]);

            Log::info("Email {$logContext} {$ticket->ticket_number} berhasil dikirim ke {$user->email}");
        } catch (Throwable $e) {
            $safeError = $this->sanitizeErrorMessage($e);
            try {
                $notification->update([
                    'status' => EmailNotification::STATUS_FAILED,
                    'error_message' => $safeError,
                ]);
            } catch (Throwable $dbErr) {
                Log::error("Gagal menyimpan status FAILED notifikasi tiket {$ticket->ticket_number}: " . $dbErr->getMessage());
            }

            Log::error("Gagal mengirim email {$logContext} {$ticket->ticket_number} ke {$user->email}: " . $safeError);
        }

        return $notification;
    }

    protected function sanitizeErrorMessage(Throwable $e): string
    {
        $raw = (string) $e->getMessage();
        $clean = @mb_convert_encoding($raw, 'UTF-8', 'UTF-8');
        if (!is_string($clean) || $clean === '') {
            $clean = preg_replace('/[^\x20-\x7E]/', '', $raw) ?? 'Kesalahan pengiriman email.';
        }

        return \Illuminate\Support\Str::limit($clean, 1000);
    }

    /**
     * Automatically find completed tickets without rating and send reminder emails.
     * By default, reminds once every $intervalDays (e.g., 7 days / weekly) after completion.
     */
    public function sendDueRatingReminders(int $intervalDays = 7, bool $forceAllUnrated = false): int
    {
        $cutoff = now()->subDays($intervalDays);
        $failedCooldown = now()->subDay();

        $query = Ticket::byStatus(Status::SELESAI)
            ->doesntHave('rating')
            ->whereHas('user', fn ($uq) => $uq->where('is_active', true)->whereNotNull('email'))
            ->with(['user.programStudy', 'service', 'category', 'programStudy']);

        if (!$forceAllUnrated) {
            $query->where(function ($q) use ($cutoff) {
                $q->where('resolved_at', '<=', $cutoff)
                  ->orWhere(function ($sq) use ($cutoff) {
                      $sq->whereNull('resolved_at')->where('updated_at', '<=', $cutoff);
                  });
            })->whereDoesntHave('emailNotifications', function ($nq) use ($cutoff, $failedCooldown) {
                $nq->where('type', EmailNotification::TYPE_RATING_REMINDER)
                   ->where(function ($sq) use ($cutoff, $failedCooldown) {
                       $sq->where(function ($qSent) use ($cutoff) {
                           $qSent->where('status', EmailNotification::STATUS_SENT)
                                 ->where('created_at', '>=', $cutoff);
                       })->orWhere(function ($qFail) use ($failedCooldown) {
                           $qFail->where('status', EmailNotification::STATUS_FAILED)
                                 ->where('created_at', '>=', $failedCooldown);
                       });
                   });
            })->whereHas('emailNotifications', function ($nq) {
                $nq->where('type', EmailNotification::TYPE_RATING_REMINDER)
                   ->where('status', EmailNotification::STATUS_SENT);
            }, '<', 3);
        }

        $sentCount = 0;

        $query->chunkById(100, function ($tickets) use (&$sentCount) {
            foreach ($tickets as $ticket) {
                $notif = $this->sendRatingReminder($ticket);
                if ($notif->status === EmailNotification::STATUS_SENT) {
                    $sentCount++;
                }
            }
        });

        return $sentCount;
    }

    /**
     * Kirim email konfirmasi bahwa pendaftaran akun alumni telah diterima dan menunggu verifikasi.
     */
    public function sendAlumniRegistrationSubmitted(AlumniRegistration $registration): EmailNotification
    {
        $registration->loadMissing('programStudy');

        return $this->dispatchAccountEmail(
            recipientEmail: $registration->email,
            type: EmailNotification::TYPE_ALUMNI_SUBMITTED,
            subject: 'Pendaftaran Akun Alumni SIPALA Diterima — Menunggu Verifikasi',
            body: "Pendaftaran akun alumni atas nama {$registration->nama} (NIM: {$registration->nim}) telah diterima dan menunggu verifikasi Admin.",
            mailable: new AlumniRegistrationSubmittedMail($registration),
            alumniRegistrationId: $registration->id,
        );
    }

    /**
     * Kirim email pemberitahuan bahwa akun alumni telah disetujui dan siap digunakan.
     */
    public function sendAlumniRegistrationApproved(AlumniRegistration $registration, User $user): EmailNotification
    {
        $user->loadMissing('programStudy');

        return $this->dispatchAccountEmail(
            recipientEmail: $user->email,
            type: EmailNotification::TYPE_ALUMNI_APPROVED,
            subject: 'Akun Alumni SIPALA Anda Telah Disetujui & Aktif',
            body: "Akun alumni atas nama {$user->nama} (NIM: {$user->nomor_identitas}) telah disetujui dan aktif.",
            mailable: new AlumniRegistrationApprovedMail($registration, $user),
            alumniRegistrationId: $registration->id,
            userId: $user->id,
        );
    }

    /**
     * Kirim email pemberitahuan penolakan pendaftaran akun alumni beserta alasannya.
     */
    public function sendAlumniRegistrationRejected(AlumniRegistration $registration): EmailNotification
    {
        return $this->dispatchAccountEmail(
            recipientEmail: $registration->email,
            type: EmailNotification::TYPE_ALUMNI_REJECTED,
            subject: 'Pendaftaran Akun Alumni SIPALA Ditolak',
            body: (string) $registration->rejection_reason,
            mailable: new AlumniRegistrationRejectedMail($registration),
            alumniRegistrationId: $registration->id,
        );
    }

    /**
     * Kirim tautan reset kata sandi untuk akun Alumni lokal.
     */
    public function sendAlumniPasswordReset(User $user, string $resetUrl): EmailNotification
    {
        return $this->dispatchAccountEmail(
            recipientEmail: $user->email,
            type: EmailNotification::TYPE_PASSWORD_RESET,
            subject: 'Atur Ulang Kata Sandi Akun Alumni SIPALA',
            body: "Permintaan reset kata sandi akun alumni untuk {$user->email}.",
            mailable: new AlumniPasswordResetMail($user, $resetUrl),
            userId: $user->id,
        );
    }

    /**
     * Helper bersama untuk mencatat log email non-tiket dan mengirim Mailable dengan error handling aman.
     */
    protected function dispatchAccountEmail(
        string $recipientEmail,
        string $type,
        string $subject,
        string $body,
        Mailable $mailable,
        ?int $alumniRegistrationId = null,
        ?int $userId = null,
    ): EmailNotification {
        $notification = EmailNotification::create([
            'ticket_id' => null,
            'alumni_registration_id' => $alumniRegistrationId,
            'user_id' => $userId,
            'recipient_email' => $recipientEmail,
            'type' => $type,
            'subject' => $subject,
            'body' => $body,
            'status' => EmailNotification::STATUS_PENDING,
        ]);

        try {
            Mail::to($recipientEmail)->send($mailable);

            $notification->update([
                'status' => EmailNotification::STATUS_SENT,
                'sent_at' => now(),
            ]);

            Log::info("Email {$type} berhasil dikirim ke {$recipientEmail}");
        } catch (Throwable $e) {
            $safeError = $this->sanitizeErrorMessage($e);
            try {
                $notification->update([
                    'status' => EmailNotification::STATUS_FAILED,
                    'error_message' => $safeError,
                ]);
            } catch (Throwable $dbErr) {
                Log::error("Gagal menyimpan status FAILED email {$type}: " . $dbErr->getMessage());
            }

            Log::error("Gagal mengirim email {$type} ke {$recipientEmail}: " . $safeError);
        }

        return $notification;
    }
}
