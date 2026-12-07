<?php

namespace App\Http\Controllers;

use App\Models\FsrAttachment;
use App\Models\ServiceTicket;
use App\Models\TicketAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Protected attachment access – files live outside the public web root (storage/app/private).
 */
class FileController extends Controller
{
    protected function serve(string $path, string $name, Request $request)
    {
        abort_unless($path && Storage::disk('local')->exists($path), 404);
        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return response()->file(Storage::disk('local')->path($path), [
            'Content-Disposition' => $disposition.'; filename="'.addslashes($name).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function attachment(Request $request, TicketAttachment $attachment)
    {
        $this->authorizeTicket($attachment->ticket);

        return $this->serve($attachment->path, $attachment->original_name, $request);
    }

    public function fsr(Request $request, FsrAttachment $fsr)
    {
        $this->authorizeTicket($fsr->ticket);

        return $this->serve($fsr->path, $fsr->original_name, $request);
    }

    public function confirmation(Request $request, ServiceTicket $ticket)
    {
        $this->authorizeTicket($ticket);

        return $this->serve((string) $ticket->confirmation_attachment, 'confirmation-'.$ticket->ticket_no.'.'.pathinfo((string) $ticket->confirmation_attachment, PATHINFO_EXTENSION), $request);
    }
}
