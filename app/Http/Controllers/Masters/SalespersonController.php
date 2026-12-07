<?php

namespace App\Http\Controllers\Masters;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Salesperson;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Sales Team Master – used only to identify the responsible salesperson and send email updates. No logins.
 */
class SalespersonController extends Controller
{
    public function index()
    {
        return view('masters.salespersons.index', ['salespersons' => Salesperson::with('branch')->withCount('tickets')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('masters.salespersons.form', ['sp' => new Salesperson(['is_active' => true, 'notify_ticket_updates' => true, 'receive_summary' => true]), 'branches' => Branch::active()->orderBy('name')->get()]);
    }

    public function edit(Salesperson $salesperson)
    {
        return view('masters.salespersons.form', ['sp' => $salesperson, 'branches' => Branch::active()->orderBy('name')->get()]);
    }

    protected function save(Request $request, Salesperson $sp)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('salespersons')->ignore($sp->id)],
            'name' => 'required|string|max:150',
            'email' => 'required|email',
            'mobile' => ['nullable', 'regex:/^\+?\d{10,13}$/'],
            'branch_id' => 'nullable|exists:branches,id',
            'reporting_manager_name' => 'nullable|string|max:150',
            'reporting_manager_email' => 'nullable|email',
        ]);
        $old = $sp->toArray();
        $sp->fill($data);
        foreach (['notify_ticket_updates', 'receive_summary', 'is_active'] as $f) {
            $sp->{$f} = $request->boolean($f);
        }
        $sp->save();
        AuditLog::record($old ? 'salesperson.updated' : 'salesperson.created', $sp, $old, $sp->toArray());

        return redirect()->route('masters.salespersons.index')->with('success', 'Salesperson saved.');
    }

    public function store(Request $request)
    {
        return $this->save($request, new Salesperson);
    }

    public function update(Request $request, Salesperson $salesperson)
    {
        return $this->save($request, $salesperson);
    }
}
