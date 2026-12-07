<?php

namespace App\Http\Controllers\Masters;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Holiday;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HolidayController extends Controller
{
    public function index(Request $request)
    {
        $year = $request->integer('year') ?: (int) now()->format('Y');

        return view('masters.holidays', [
            'holidays' => Holiday::with('branch')->whereYear('date', $year)->orderBy('date')->get(),
            'branches' => Branch::orderBy('name')->get(), 'year' => $year,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'date' => 'required|date',
            'name' => 'required|string|max:150',
            'branch_id' => 'nullable|exists:branches,id',
            'type' => ['required', Rule::in(array_keys(Holiday::TYPES))],
            'start_time' => 'nullable|required_unless:type,holiday|date_format:H:i',
            'end_time' => 'nullable|required_unless:type,holiday|date_format:H:i|after:start_time',
        ]);
        $h = Holiday::create($data);
        AuditLog::record('holiday.created', $h, [], $data);

        return back()->with('success', 'Calendar entry added.');
    }

    public function destroy(Holiday $holiday)
    {
        AuditLog::record('holiday.deleted', $holiday, $holiday->toArray());
        $holiday->delete();

        return back()->with('success', 'Calendar entry removed.');
    }
}
