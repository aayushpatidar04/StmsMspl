<?php

namespace App\Http\Controllers\Masters;

use App\Http\Controllers\Controller;
use App\Models\Lookup;
use App\Models\SlaConfig;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * SLA targets (in working hours) by priority / category / coverage. The most specific match applies.
 */
class SlaController extends Controller
{
    public function index()
    {
        return view('masters.sla', [
            'rows' => SlaConfig::with('priority', 'category', 'coverage')->orderBy('metric')->get(),
            'priorities' => Lookup::options('priority'), 'categories' => Lookup::options('category'), 'coverages' => Lookup::options('coverage'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'metric' => ['required', Rule::in(array_keys(SlaConfig::METRICS))],
            'priority_id' => 'nullable|exists:lookups,id', 'category_id' => 'nullable|exists:lookups,id', 'coverage_id' => 'nullable|exists:lookups,id',
            'working_hours' => 'required|numeric|min:0.25|max:2000',
        ]);
        SlaConfig::create($data + ['is_active' => true]);

        return back()->with('success', 'SLA target added.');
    }

    public function destroy(SlaConfig $sla)
    {
        $sla->delete();

        return back()->with('success', 'SLA target removed.');
    }
}
