<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\SalesReportSchedule;
use App\Services\SalesSummaryService;
use Illuminate\Http\Request;

class SalesScheduleController extends Controller
{
    public function index()
    {
        return view('admin.schedules.index', ['schedules' => SalesReportSchedule::with('branch')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('admin.schedules.form', ['s' => new SalesReportSchedule(['frequency' => 'daily', 'send_time' => '09:00', 'is_active' => true, 'attach_excel' => true, 'send_to_salespersons' => true]), 'branches' => Branch::orderBy('name')->get()]);
    }

    public function edit(SalesReportSchedule $schedule)
    {
        return view('admin.schedules.form', ['s' => $schedule, 'branches' => Branch::orderBy('name')->get()]);
    }

    protected function save(Request $request, SalesReportSchedule $s)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'frequency' => 'required|in:daily,weekly,monthly',
            'send_time' => 'required|date_format:H:i',
            'weekday' => 'nullable|required_if:frequency,weekly|integer|between:0,6',
            'month_day' => 'nullable|required_if:frequency,monthly|integer|between:1,31',
            'branch_id' => 'nullable|exists:branches,id',
            'extra_recipients' => 'nullable|string|max:2000',
        ]);
        $s->fill($data);
        foreach (['send_to_salespersons', 'send_to_managers', 'attach_excel', 'is_active'] as $f) {
            $s->{$f} = $request->boolean($f);
        }
        $s->save();

        return redirect()->route('admin.schedules.index')->with('success', 'Schedule saved.');
    }

    public function store(Request $request)
    {
        return $this->save($request, new SalesReportSchedule);
    }

    public function update(Request $request, SalesReportSchedule $schedule)
    {
        return $this->save($request, $schedule);
    }

    public function destroy(SalesReportSchedule $schedule)
    {
        $schedule->delete();

        return back()->with('success', 'Schedule deleted.');
    }

    public function sendNow(SalesReportSchedule $schedule, SalesSummaryService $svc)
    {
        $n = $svc->send($schedule);

        return back()->with('success', "{$n} summary email(s) queued for delivery.");
    }
}
