<?php

namespace App\Http\Controllers\Masters;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\EscalationConfig;
use App\Models\User;
use App\Models\WorkingSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BranchController extends Controller
{
    public function index()
    {
        return view('masters.branches.index', ['branches' => Branch::with('coordinator', 'manager', 'head', 'director')->withCount('engineers')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('masters.branches.form', $this->formData(new Branch(['is_active' => true])));
    }

    public function edit(Branch $branch)
    {
        return view('masters.branches.form', $this->formData($branch->load('schedules', 'users')));
    }

    protected function formData(Branch $branch): array
    {
        $users = User::active()->orderBy('name')->get();
        $schedules = [];
        foreach (range(0, 6) as $d) {
            $s = $branch->exists ? $branch->schedules->firstWhere('weekday', $d) : null;
            $schedules[$d] = $s ?? new WorkingSchedule(['weekday' => $d, 'is_working' => $d !== 0, 'start_time' => '09:30:00', 'end_time' => $d === 6 ? '14:00:00' : '18:00:00']);
        }
        $esc = $branch->exists ? EscalationConfig::where('branch_id', $branch->id)->pluck('working_hours', 'level') : collect();

        return compact('branch', 'users', 'schedules', 'esc');
    }

    protected function validated(Request $request, ?Branch $branch = null): array
    {
        $userRule = 'nullable|exists:users,id';

        return $request->validate([
            'code' => ['required', 'alpha_num', 'max:10', Rule::unique('branches')->ignore($branch?->id)],
            'name' => 'required|string|max:150',
            'address' => 'nullable|string|max:1000',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email',
            'coordinator_id' => $userRule, 'manager_id' => $userRule, 'head_id' => $userRule, 'director_id' => $userRule,
            'alt_manager_id' => $userRule, 'alt_head_id' => $userRule, 'alt_director_id' => $userRule,
            'is_active' => 'nullable|boolean',
            'users' => 'nullable|array', 'users.*' => 'exists:users,id',
            'schedule' => 'required|array',
            'schedule.*.is_working' => 'nullable|boolean',
            'schedule.*.start_time' => 'nullable|date_format:H:i|required_with:schedule.*.is_working',
            'schedule.*.end_time' => 'nullable|date_format:H:i',
            'escalation' => 'nullable|array',
            'escalation.*' => 'nullable|numeric|min:0.25|max:500',
        ]);
    }

    protected function save(Request $request, Branch $branch): void
    {
        $data = $this->validated($request, $branch->exists ? $branch : null);
        DB::transaction(function () use ($data, $branch, $request) {
            $old = $branch->exists ? $branch->toArray() : [];
            $branch->fill(collect($data)->except(['users', 'schedule', 'escalation'])->all());
            $branch->code = strtoupper($branch->code);
            $branch->is_active = $request->boolean('is_active');
            $branch->save();
            $branch->users()->sync($data['users'] ?? []);
            foreach (range(0, 6) as $d) {
                $row = $data['schedule'][$d] ?? [];
                WorkingSchedule::updateOrCreate(['branch_id' => $branch->id, 'weekday' => $d], [
                    'is_working' => ! empty($row['is_working']),
                    'start_time' => $row['start_time'] ?? null,
                    'end_time' => $row['end_time'] ?? null,
                ]);
            }
            foreach ([2, 3, 4] as $level) {
                $h = $data['escalation'][$level] ?? null;
                if ($h === null || $h === '') {
                    EscalationConfig::where('branch_id', $branch->id)->where('level', $level)->delete();
                } else {
                    EscalationConfig::updateOrCreate(['branch_id' => $branch->id, 'level' => $level], ['working_hours' => $h]);
                }
            }
            AuditLog::record($old ? 'branch.updated' : 'branch.created', $branch, $old, $branch->toArray());
        });
    }

    public function store(Request $request)
    {
        $branch = new Branch;
        $this->save($request, $branch);

        return redirect()->route('masters.branches.index')->with('success', 'Branch created.');
    }

    public function update(Request $request, Branch $branch)
    {
        $this->save($request, $branch);

        return redirect()->route('masters.branches.index')->with('success', 'Branch updated.');
    }
}
