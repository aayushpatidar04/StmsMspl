<?php

namespace App\Http\Controllers;

use App\Models\ServiceVisit;
use App\Services\TicketService;
use Illuminate\Http\Request;

class FsrController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $status = in_array($request->input('status'), ['submitted', 'rejected', 'verified', 'awaited'], true) ? $request->input('status') : 'submitted';
        $visits = ServiceVisit::with(['ticket.branch', 'engineer', 'fsrs.reviewer'])
            ->whereHas('ticket', fn ($q) => $q->visibleTo($user))
            ->when($status === 'awaited', fn ($q) => $q->whereNotNull('ended_at')->whereNull('submitted_at'),
                fn ($q) => $q->where('fsr_status', $status)->whereNotNull('submitted_at'))
            ->latest('updated_at')->paginate(20)->withQueryString();

        return view('fsr.index', compact('visits', 'status'));
    }

    public function verify(Request $request, ServiceVisit $visit, TicketService $service)
    {
        $this->authorizeTicket($visit->ticket);
        $request->validate(['remarks' => 'nullable|string|max:1000', 'readable' => 'accepted'],
            ['readable.accepted' => 'Confirm that the FSR is readable and complete.']);
        $service->verifyFsr($visit, $request->user(), $request->input('remarks'));

        return back()->with('success', 'FSR verified.');
    }

    public function reject(Request $request, ServiceVisit $visit, TicketService $service)
    {
        $this->authorizeTicket($visit->ticket);
        $data = $request->validate(['remarks' => 'required|string|min:5|max:1000']);
        $service->rejectFsr($visit, $request->user(), $data['remarks']);

        return back()->with('success', 'FSR rejected. The engineer has been asked to resubmit via WhatsApp.');
    }
}
