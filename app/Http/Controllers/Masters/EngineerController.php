<?php

namespace App\Http\Controllers\Masters;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Engineer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EngineerController extends Controller
{
    public function index(Request $request)
    {
        $engineers = Engineer::with('branch', 'reportingManager')->withCount('openAssignments')
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->integer('branch_id')))
            ->orderBy('name')->get();

        return view('masters.engineers.index', ['engineers' => $engineers, 'branches' => Branch::orderBy('name')->get()]);
    }

    public function create()
    {
        return view('masters.engineers.form', $this->formData(new Engineer(['is_active' => true, 'availability' => 'available'])));
    }

    public function edit(Engineer $engineer)
    {
        return view('masters.engineers.form', $this->formData($engineer));
    }

    protected function formData(Engineer $engineer): array
    {
        return ['engineer' => $engineer, 'branches' => Branch::active()->orderBy('name')->get(),
            'managers' => User::active()->whereIn('role', ['service_manager', 'service_head', 'service_coordinator'])->orderBy('name')->get()];
    }

    protected function save(Request $request, Engineer $engineer)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('engineers')->ignore($engineer->id)],
            'name' => 'required|string|max:150',
            'mobile' => ['required', 'regex:/^\+?\d{10,13}$/'],
            'whatsapp' => ['nullable', 'regex:/^\+?\d{10,13}$/'],
            'email' => 'nullable|email',
            'branch_id' => 'required|exists:branches,id',
            'reporting_manager_id' => 'nullable|exists:users,id',
            'skills' => 'nullable|string|max:250',
            'availability' => ['required', Rule::in(array_keys(Engineer::AVAILABILITY))],
        ]);
        $old = $engineer->toArray();
        $engineer->fill($data);
        $engineer->is_active = $request->boolean('is_active');
        $engineer->save();
        AuditLog::record($old ? 'engineer.updated' : 'engineer.created', $engineer, $old, $engineer->toArray());

        return redirect()->route('masters.engineers.index')->with('success', 'Engineer saved.');
    }

    public function store(Request $request)
    {
        return $this->save($request, new Engineer);
    }

    public function update(Request $request, Engineer $engineer)
    {
        return $this->save($request, $engineer);
    }
}
