<?php

namespace App\Http\Controllers;

use App\Http\Requests\TicketRequest;
use App\Http\Requests\SalesTicketRequest;
use App\Models\Branch;
use App\Models\Lookup;
use App\Models\Salesperson;
use App\Services\TicketService;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;

/**
 * Public service request registration – customers, Sales Team, engineers and staff, without login.
 */
class PublicRequestController extends Controller
{
    public function create()
    {
        return view('public.request', [
            'branches' => Branch::active()->orderBy('name')->get(),
            'sources' => Lookup::options('source'),
            'salespersons' => Salesperson::active()->orderBy('name')->get(['id', 'name', 'branch_id']),
            'formToken' => Crypt::encryptString((string) now()->timestamp),
        ]);
    }

    public function createSales()
    {
        return view('public.sales-request', [
            'branches' => Branch::active()->orderBy('name')->get(),
            'sources' => Lookup::options('source'),
            'salespersons' => Salesperson::active()->orderBy('name')->get(['id', 'name', 'branch_id']),
            'categories' => Lookup::options('category'),
            'coverages' => Lookup::options('coverage'),
            'priorities' => Lookup::options('priority'),
            'formToken' => Crypt::encryptString((string) now()->timestamp),
        ]);
    }

    public function storeSales(SalesTicketRequest $request, TicketService $service)
    {
        try {
            $ts = (int) Crypt::decryptString((string) $request->input('form_token'));
        } catch (\Throwable) {
            $ts = 0;
        }
        $age = now()->timestamp - $ts;
        if ($age < 4 || $age > 7200) {
            throw ValidationException::withMessages(['form' => 'The form expired or was submitted too quickly. Please try again.']);
        }

        $data = $request->validated();
        $data['source_id'] ??= Lookup::idFor('source', 'web_form');
        $ticket = $service->register($data, null, true, $request->file('attachments', []));

        return redirect()->route('request.thanks')->with('ticket_no', $ticket->ticket_no);
    }

    public function store(TicketRequest $request, TicketService $service)
    {
        // Time-trap spam protection: reject forms submitted in under 4 seconds or older than 2 hours
        try {
            $ts = (int) Crypt::decryptString((string) $request->input('form_token'));
        } catch (\Throwable) {
            $ts = 0;
        }
        $age = now()->timestamp - $ts;
        if ($age < 4 || $age > 7200) {
            throw ValidationException::withMessages(['form' => 'The form expired or was submitted too quickly. Please try again.']);
        }

        $data = $request->validated();
        $data['source_id'] ??= Lookup::idFor('source', 'web_form');
        $ticket = $service->register($data, null, true, $request->file('attachments', []));

        return redirect()->route('request.thanks')->with('ticket_no', $ticket->ticket_no);
    }

    public function thanks()
    {
        abort_unless(session('ticket_no'), 404);

        return view('public.thanks', ['ticketNo' => session('ticket_no')]);
    }
}
