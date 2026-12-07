<?php

namespace App\Http\Controllers;

use App\Models\AccessToken;
use App\Models\FsrAttachment;
use App\Models\Lookup;
use App\Models\TicketAttachment;
use App\Services\EngineerLinkService;
use App\Services\EngineerVisitService;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Mobile-friendly service ticket page opened by engineers from the WhatsApp link. No app or password needed;
 * identity is verified by a one-time code sent to the engineer's own WhatsApp / email.
 */
class EngineerPortalController extends Controller
{
    public function __construct(protected EngineerLinkService $links, protected EngineerVisitService $visits) {}

    protected function resolve(string $token): AccessToken
    {
        $tok = $this->links->find($token);
        if (! $tok || ! $tok->isUsable() || ! $tok->assignment || (int) $tok->assignment->engineer_id !== (int) $tok->engineer_id) {
            abort(response()->view('engineer.invalid', [], 410));
        }

        return $tok;
    }

    protected function isVerified(Request $request, AccessToken $tok): bool
    {
        if (! $this->links->otpRequired()) {
            return true;
        }

        return $request->cookie($this->links->cookieName($tok)) === 'ok:'.$tok->id.':'.$tok->engineer_id;
    }

    protected function verified(Request $request, string $token): AccessToken
    {
        $tok = $this->resolve($token);
        if (! $this->isVerified($request, $tok)) {
            abort(redirect()->route('engineer.show', $token)->withErrors(['otp' => 'Please verify your identity first.']));
        }
        $tok->forceFill(['last_used_at' => now()])->save();

        return $tok;
    }

    protected function done(Request $request, string $token, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message]);
        }

        return redirect()->route('engineer.show', $token)->with('success', $message);
    }

    public function show(Request $request, string $token)
    {
        $tok = $this->resolve($token);
        if (! $this->isVerified($request, $tok)) {
            return view('engineer.otp', ['tok' => $tok, 'token' => $token]);
        }
        $tok->forceFill(['last_used_at' => now()])->save();
        $tok->load(['ticket.branch.coordinator', 'ticket.priority', 'ticket.coverage', 'ticket.category', 'ticket.attachments', 'assignment.supportEngineer']);
        $asg = $tok->assignment;
        $visit = $asg->visit()->with(['fsrs', 'updates'])->first();

        return view('engineer.ticket', [
            'tok' => $tok, 'token' => $token, 'ticket' => $tok->ticket, 'asg' => $asg, 'visit' => $visit,
            'stage' => $this->visits->stage($asg, $visit),
            'pendingReasons' => Lookup::options('pending_reason'),
            'maxMb' => (int) Settings::get('max_upload_mb', 10),
        ]);
    }

    public function sendOtp(Request $request, string $token)
    {
        $tok = $this->resolve($token);
        if ($tok->otp_expires_at && $tok->otp_expires_at->copy()->subMinutes((int) Settings::get('otp_valid_minutes', 10))->addSeconds(60)->isFuture()) {
            return back()->withErrors(['otp' => 'Please wait a minute before requesting another code.']);
        }
        $sent = $this->links->sendOtp($tok);

        return back()->with($sent ? 'success' : 'error', $sent
            ? 'A verification code has been sent to your registered WhatsApp number / email.'
            : 'The verification code could not be sent. Please contact your Service Coordinator.')->with('otp_sent', true);
    }

    public function verifyOtp(Request $request, string $token)
    {
        $tok = $this->resolve($token);
        $request->validate(['otp' => 'required|digits:6']);
        if (! $this->links->verifyOtp($tok, $request->input('otp'))) {
            return back()->withErrors(['otp' => 'Invalid or expired code.'])->with('otp_sent', true);
        }
        $minutes = min((int) Settings::get('device_trust_days', 7) * 1440, max(1, (int) now()->diffInMinutes($tok->expires_at)));
        Cookie::queue($this->links->cookieName($tok), 'ok:'.$tok->id.':'.$tok->engineer_id, $minutes, null, null, $request->isSecure(), true, false, 'lax');

        return redirect()->route('engineer.show', $token);
    }

    public function accept(Request $request, string $token)
    {
        $this->visits->accept($this->verified($request, $token));

        return $this->done($request, $token, 'Service call accepted. Thank you.');
    }

    public function decline(Request $request, string $token)
    {
        $tok = $this->verified($request, $token);
        $data = $request->validate(['reason' => 'required|string|min:5|max:1000']);
        $this->visits->decline($tok, $data['reason']);

        return view('engineer.invalid', ['message' => 'You have declined this service call. The Service Coordinator has been informed.']);
    }

    public function travel(Request $request, string $token)
    {
        $this->visits->startTravel($this->verified($request, $token));

        return $this->done($request, $token, 'Travel start recorded.');
    }

    public function start(Request $request, string $token)
    {
        $tok = $this->verified($request, $token);
        $data = $request->validate(['lat' => 'nullable|numeric|between:-90,90', 'lng' => 'nullable|numeric|between:-180,180']);
        $this->visits->startVisit($tok, $data['lat'] ?? null, $data['lng'] ?? null);

        return $this->done($request, $token, 'Service call started. Start time recorded.');
    }

    public function update(Request $request, string $token)
    {
        $tok = $this->verified($request, $token);
        $data = $request->validate(['note' => 'required|string|max:2000']);
        $this->visits->statusUpdate($tok, $data['note']);

        return $this->done($request, $token, 'Status update sent.');
    }

    public function support(Request $request, string $token)
    {
        $tok = $this->verified($request, $token);
        $data = $request->validate(['note' => 'required|string|max:2000']);
        $this->visits->statusUpdate($tok, $data['note'], 'tech_support');

        return $this->done($request, $token, 'Technical support request sent to the Service Coordinator.');
    }

    public function end(Request $request, string $token)
    {
        $tok = $this->verified($request, $token);
        $data = $request->validate([
            'outcome' => ['required', Rule::in(array_keys(config('stms.visit_outcomes')))],
            'pending_reason_id' => 'nullable|required_unless:outcome,resolved|exists:lookups,id',
            'remarks' => 'nullable|required_unless:outcome,resolved|string|max:2000',
            'lat' => 'nullable|numeric|between:-90,90', 'lng' => 'nullable|numeric|between:-180,180',
        ], ['pending_reason_id.required_unless' => 'Select the pending reason.', 'remarks.required_unless' => 'Describe the next action required.']);
        $this->visits->endVisit($tok, $data);

        return $this->done($request, $token, 'Service call ended. Now upload the FSR (if not done) and submit the visit.');
    }

    public function uploadFsr(Request $request, string $token)
    {
        $tok = $this->verified($request, $token);
        $kb = (int) Settings::get('max_upload_mb', 10) * 1024;
        $request->validate([
            'files' => 'required|array|min:1|max:15',
            'files.*' => "file|mimes:jpg,jpeg,png,pdf|max:{$kb}",
            'source' => ['nullable', Rule::in(['upload', 'camera'])],
        ], ['files.*.mimes' => 'Only PDF, JPG, JPEG or PNG files are allowed.', 'files.*.max' => "Each file must be under {$kb} KB."]);
        $n = $this->visits->uploadFsr($tok, $request->file('files'), $request->input('source', 'upload'));

        return $this->done($request, $token, "{$n} FSR page(s) uploaded.");
    }

    public function removeFsr(Request $request, string $token, FsrAttachment $fsr)
    {
        $this->visits->removeFsr($this->verified($request, $token), $fsr);

        return $this->done($request, $token, 'Page removed.');
    }

    public function submit(Request $request, string $token)
    {
        $this->visits->submitVisit($this->verified($request, $token));

        return $this->done($request, $token, 'Service visit submitted. The Service Coordinator will verify the FSR.');
    }

    public function file(Request $request, string $token, string $kind, int $id)
    {
        $tok = $this->verified($request, $token);
        $file = match ($kind) {
            'attachment' => TicketAttachment::where('service_ticket_id', $tok->service_ticket_id)->findOrFail($id),
            'fsr' => FsrAttachment::where('service_ticket_id', $tok->service_ticket_id)->where('engineer_id', $tok->engineer_id)->findOrFail($id),
            default => abort(404),
        };
        abort_unless(Storage::disk('local')->exists($file->path), 404);

        return response()->file(Storage::disk('local')->path($file->path), ['X-Content-Type-Options' => 'nosniff']);
    }

    /** Render validation errors from service-layer checks consistently for JSON callers. */
    public function callAction($method, $parameters)
    {
        try {
            return $this->{$method}(...array_values($parameters));
        } catch (ValidationException $e) {
            if (request()->expectsJson()) {
                return response()->json(['ok' => false, 'message' => collect($e->errors())->flatten()->first()], 422);
            }
            throw $e;
        }
    }
}
