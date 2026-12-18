<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\NotificationLog;
use App\Models\NotificationTemplate;
use App\Models\ServiceTicket;
use App\Models\User;
use App\Support\NotificationEvents;
use App\Support\Settings;
use App\Support\TicketStatus;
use Illuminate\Database\QueryException;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

/**
 * Central notification dispatcher. Every message is logged in notification_logs first (status "queued")
 * and delivered after the HTTP response is sent, so SMTP / WhatsApp outages never block ticket operations.
 * Failed messages are retried by the scheduler (stms:monitor).
 */
class NotificationService
{
    public const MAX_ATTEMPTS = 5;

    protected array $queued = [];

    protected bool $terminatingRegistered = false;

    public function __construct(protected WhatsAppService $whatsApp) {}

    public function enabled(string $event, string $channel): bool
    {
        return Settings::bool("notify.{$event}.{$channel}", true);
    }

    /** Standard placeholder values for a ticket. */
    public function ticketVars(?ServiceTicket $t, array $extra = []): array
    {
        $base = [
            'company_name' => Settings::get('company_name') ?: config('stms.company_name'),
            'company_short' => Settings::get('company_short') ?: config('stms.short_name'),
        ];
        if ($t) {
            $t->loadMissing(['branch.coordinator', 'priority', 'source', 'currentAssignment.engineer', 'openPendingAction.reason', 'salesperson']);
            $asg = $t->currentAssignment;
            $pa = $t->openPendingAction;
            $coord = $t->acknowledgedBy ?? $t->branch?->coordinator;
            $base += [
                'ticket_no' => $t->ticket_no,
                'branch_name' => $t->branch?->name,
                'customer_name' => $t->customer_name,
                'contact_person' => $t->contact_person,
                'contact_number' => $t->contact_number,
                'site_location' => trim($t->city.($t->pin_code ? ' - '.$t->pin_code : '')),
                'site_address' => $t->site_address,
                'product_details' => $t->productSummary().($t->serialSummary() ? ' (S/N '.$t->serialSummary().')' : ''),
                'problem_description' => $t->problem_description,
                'received_at' => fmt_dt($t->received_at),
                'priority' => $t->priority?->name ?? '—',
                'source' => $t->source?->name ?? '—',
                'status' => TicketStatus::label($t->status),
                'coordinator_name' => $coord?->name ?? '—',
                'coordinator_phone' => $coord?->mobile ? '('.$coord->mobile.')' : ($t->branch?->phone ? '('.$t->branch->phone.')' : ''),
                'expected_next_update' => fmt_dt($t->expected_next_update_at),
                'engineer_name' => $asg?->engineer?->name ?? 'Not yet assigned',
                'scheduled_attendance' => $asg ? fmt_dt($asg->plannedAt()) : '—',
                'pending_reason' => $pa?->reason?->name ?? '—',
                'next_action' => $pa?->next_action ?? '—',
                'expected_resolution' => $pa?->expected_resolution_date?->format('d-M-Y') ?? '—',
                'closed_at' => fmt_dt($t->closed_at),
                'salesperson_name' => $t->salesperson?->name ?? 'Sir/Madam',
                'ticket_url' => route('tickets.show', $t),
            ];
        }

        return array_merge($base, $extra);
    }

    public function render(string $event, string $channel, array $vars): array
    {
        $tpl = NotificationTemplate::where('event', $event)->where('channel', $channel)->where('is_active', true)->first();
        [$subject, $body] = $tpl ? [$tpl->subject, $tpl->body] : (NotificationEvents::DEFAULTS["{$event}.{$channel}"] ?? [null, '']);
        $replace = [];
        foreach ($vars as $k => $v) {
            if (is_scalar($v) || $v === null) {
                $replace['{'.$k.'}'] = (string) $v;
            }
        }
        $params = [];
        if ($tpl?->wa_template_name) {
            preg_match_all('/\{([a-z0-9_]+)\}/', $body, $m);
            foreach ($m[1] as $name) {
                $params[] = (string) ($vars[$name] ?? '-');
            }
        }

        return [
            'subject' => $subject ? strtr($subject, $replace) : null,
            'body' => strtr($body, $replace),
            'wa_template' => $tpl?->wa_template_name,
            'wa_lang' => $tpl?->wa_template_lang,
            'wa_params' => $params,
        ];
    }

    public function email(string $event, ?ServiceTicket $ticket, ?string $to, ?string $name, array $vars = [], array $opts = []): ?NotificationLog
    {
        if (! $to || ! filter_var($to, FILTER_VALIDATE_EMAIL) || ! $this->enabled($event, 'email')) {
            return null;
        }
        $r = $this->render($event, 'email', $this->ticketVars($ticket, $vars));

        return $this->queue([
            'service_ticket_id' => $ticket?->id, 'event' => $event, 'channel' => 'email', 'recipient' => $to,
            'recipient_name' => $name, 'subject' => $opts['subject'] ?? $r['subject'], 'body' => $opts['body'] ?? $r['body'],
            'payload' => array_filter(['html' => $opts['html'] ?? null, 'attachment' => $opts['attachment'] ?? null]) ?: null,
            'dedupe_key' => $opts['dedupe'] ?? null,
        ]);
    }

    public function whatsapp(string $event, ?ServiceTicket $ticket, ?string $to, ?string $name, array $vars = [], array $opts = []): ?NotificationLog
    {
        if (! $to || ! $this->enabled($event, 'whatsapp')) {
            return null;
        }
        $r = $this->render($event, 'whatsapp', $this->ticketVars($ticket, $vars));

        return $this->queue([
            'service_ticket_id' => $ticket?->id, 'event' => $event, 'channel' => 'whatsapp', 'recipient' => $to,
            'recipient_name' => $name, 'body' => $r['body'],
            'payload' => $r['wa_template'] ? ['template' => $r['wa_template'], 'lang' => $r['wa_lang'], 'params' => $r['wa_params']] : null,
            'dedupe_key' => $opts['dedupe'] ?? null,
        ], $opts['sync'] ?? false);
    }

    public function dashboard(string $event, ?ServiceTicket $ticket, User $user, string $title, ?string $body = null, string $level = 'info'): void
    {
        if (! $this->enabled($event, 'dashboard')) {
            return;
        }
        Alert::create(['user_id' => $user->id, 'service_ticket_id' => $ticket?->id, 'title' => $title, 'body' => $body, 'level' => $level]);
    }

    /** Notify a user on all of email / WhatsApp / dashboard (as enabled for the event). */
    public function user(string $event, ?ServiceTicket $ticket, User $user, array $vars = [], array $opts = []): void
    {
        $this->email($event, $ticket, $user->email, $user->name, $vars, ['dedupe' => isset($opts['dedupe']) ? $opts['dedupe'].':e:'.$user->id : null]);
        $this->whatsapp($event, $ticket, $user->whatsappNumber(), $user->name, $vars, ['dedupe' => isset($opts['dedupe']) ? $opts['dedupe'].':w:'.$user->id : null]);
        if (! empty($opts['title'])) {
            $this->dashboard($event, $ticket, $user, $opts['title'], $opts['body'] ?? null, $opts['level'] ?? 'info');
        }
    }

    /** Send a ticket update to the responsible salesperson and additional recipients. */
    public function salesUpdate(ServiceTicket $ticket, string $updateEvent, array $vars = []): void
    {
        foreach ($ticket->salesRecipients() as $email => $name) {
            $this->email('sales_update', $ticket, $email, $name, array_merge(['update_event' => $updateEvent, 'reason' => '—', 'salesperson_name' => $name], $vars));
        }
    }

    protected function queue(array $data, bool $sync = false): ?NotificationLog
    {
        try {
            $log = NotificationLog::create($data + ['status' => 'queued']);
        } catch (QueryException $e) {
            if (str_contains($e->getMessage(), 'dedupe_key') || (int) ($e->errorInfo[1] ?? 0) === 1062) {
                return null; // duplicate notification prevented
            }
            throw $e;
        }
        if ($sync) {
            $this->deliver($log);

            return $log;
        }
        $this->queued[] = $log->id;
        if (! $this->terminatingRegistered) {
            $this->terminatingRegistered = true;
            app()->terminating(fn () => $this->flush());
        }

        return $log;
    }

    /** Deliver messages queued during this request. */
    public function flush(): void
    {
        $ids = $this->queued;
        $this->queued = [];
        foreach (NotificationLog::whereIn('id', $ids)->where('status', 'queued')->get() as $log) {
            $this->deliver($log);
        }
    }

    /** Retry queued / failed messages (called every minute by the scheduler). */
    public function retryPending(int $limit = 100): int
    {
        $logs = NotificationLog::whereIn('status', ['queued', 'failed'])
            ->where('attempts', '<', self::MAX_ATTEMPTS)
            ->where('updated_at', '<=', now()->subMinute())
            ->orderBy('id')->limit($limit)->get();
        foreach ($logs as $log) {
            $this->deliver($log);
        }

        return $logs->count();
    }

    public function deliver(NotificationLog $log): bool
    {
        $log->attempts++;
        try {
            if ($log->channel === 'email') {
                $this->sendEmail($log);
                $ok = true;
                $err = null;
            } elseif ($log->channel === 'whatsapp') {
                $p = $log->payload ?? [];
                $res = $this->whatsApp->send($log->recipient, (string) $log->body, $p['template'] ?? null, $p['params'] ?? [], $p['lang'] ?? null);
                $ok = $res['ok'];
                $err = $res['error'];
                $log->provider_message_id = $res['id'];
            } else {
                $ok = true;
                $err = null;
            }
        } catch (\Throwable $e) {
            $ok = false;
            $err = $e->getMessage();
            Log::warning('Notification delivery failed', ['id' => $log->id, 'error' => $err]);
        }
        $log->status = $ok ? 'sent' : 'failed';
        $log->error = $ok ? null : mb_substr((string) $err, 0, 2000);
        if ($log->event === 'engineer_otp') {
            // Never keep one-time codes in the log, and never retry them (the engineer requests a fresh code)
            $log->body = preg_replace('/\b\d{6}\b/', '******', (string) $log->body);
            $log->subject = $log->subject ? preg_replace('/\b\d{6}\b/', '******', $log->subject) : $log->subject;
            $log->payload = null;
            $log->attempts = self::MAX_ATTEMPTS;
        }
        $log->sent_at = $ok ? now() : null;
        $log->save();

        return $ok;
    }

    protected function sendEmail(NotificationLog $log): void
    {
        $p = $log->payload ?? [];
        $html = $p['html'] ?? view('emails.layout', ['body' => $log->body, 'subject' => $log->subject])->render();
        Mail::html($html, function (Message $m) use ($log, $p) {
            $m->to($log->recipient, $log->recipient_name)->subject((string) $log->subject);
            if (! empty($p['attachment']) && Storage::disk('local')->exists($p['attachment'])) {
                $m->attach(Storage::disk('local')->path($p['attachment']));
            }
        });
    }
}
