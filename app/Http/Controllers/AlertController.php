<?php

namespace App\Http\Controllers;

use App\Models\Alert;

class AlertController extends Controller
{
    public function index()
    {
        $alerts = Alert::with('ticket')->where('user_id', auth()->id())->latest()->paginate(30);

        return view('alerts', compact('alerts'));
    }

    public function open(Alert $alert)
    {
        abort_unless((int) $alert->user_id === (int) auth()->id(), 403);
        $alert->update(['read_at' => $alert->read_at ?? now()]);

        return $alert->service_ticket_id ? redirect()->route('tickets.show', $alert->service_ticket_id) : redirect()->route('alerts.index');
    }

    public function readAll()
    {
        Alert::where('user_id', auth()->id())->whereNull('read_at')->update(['read_at' => now()]);

        return back();
    }
}
