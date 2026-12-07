<?php

namespace App\Services;

use App\Models\AccessToken;
use App\Models\TicketAssignment;
use App\Support\Settings;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Secure, ticket-specific, time-limited and revocable engineer access links with OTP verification.
 * Only the SHA-256 hash of the token is stored; the plain link is shown/sent once.
 */
class EngineerLinkService
{
    public function __construct(protected NotificationService $notify) {}

    /** Revoke previous links for the ticket and issue a new one for the assignment. Returns the plain URL. */
    public function issue(TicketAssignment $asg): string
    {
        AccessToken::where('service_ticket_id', $asg->service_ticket_id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
        $plain = Str::random(48);
        AccessToken::create([
            'token_hash' => hash('sha256', $plain),
            'service_ticket_id' => $asg->service_ticket_id,
            'engineer_id' => $asg->engineer_id,
            'ticket_assignment_id' => $asg->id,
            'expires_at' => now()->addDays((int) Settings::get('engineer_link_days', 7)),
        ]);

        return route('engineer.show', $plain);
    }

    public function find(string $plain): ?AccessToken
    {
        return AccessToken::with(['ticket', 'engineer', 'assignment'])->where('token_hash', hash('sha256', $plain))->first();
    }

    public function revokeForTicket(int $ticketId): void
    {
        AccessToken::where('service_ticket_id', $ticketId)->whereNull('revoked_at')->update(['revoked_at' => now()]);
    }

    public function otpRequired(): bool
    {
        return Settings::bool('engineer_otp_enabled', true);
    }

    public function cookieName(AccessToken $t): string
    {
        return 'stms_eng_'.$t->id;
    }

    public function sendOtp(AccessToken $t): bool
    {
        $otp = (string) random_int(100000, 999999);
        $minutes = (int) Settings::get('otp_valid_minutes', 10);
        $t->update(['otp_hash' => Hash::make($otp), 'otp_expires_at' => now()->addMinutes($minutes), 'otp_attempts' => 0]);
        $vars = ['otp' => $otp, 'otp_minutes' => $minutes];
        $sent = false;
        // OTP is delivered synchronously so the engineer gets it immediately
        if ($log = $this->notify->whatsapp('engineer_otp', $t->ticket, $t->engineer->whatsappNumber(), $t->engineer->name, $vars, ['sync' => true])) {
            $sent = $log->status === 'sent';
        }
        if ($t->engineer->email && $log = $this->notify->email('engineer_otp', $t->ticket, $t->engineer->email, $t->engineer->name, $vars)) {
            $this->notify->deliver($log);
            $sent = $sent || $log->status === 'sent';
        }

        return $sent;
    }

    public function verifyOtp(AccessToken $t, string $otp): bool
    {
        if (! $t->otp_hash || ! $t->otp_expires_at || $t->otp_expires_at->isPast() || $t->otp_attempts >= 5) {
            return false;
        }
        $t->increment('otp_attempts');
        if (Hash::check($otp, $t->otp_hash)) {
            $t->update(['otp_hash' => null, 'otp_expires_at' => null, 'otp_attempts' => 0]);

            return true;
        }

        return false;
    }
}
