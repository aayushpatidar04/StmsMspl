<?php

namespace App\Http\Controllers\Masters;

use App\Http\Controllers\Controller;
use App\Models\Lookup;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Configurable masters: request sources, service categories, priorities, coverage and pending reasons.
 */
class LookupController extends Controller
{
    protected function checkType(string $type): void
    {
        abort_unless(isset(config('stms.lookup_types')[$type]), 404);
    }

    public function index(string $type)
    {
        $this->checkType($type);

        return view('masters.lookups', ['type' => $type, 'title' => config('stms.lookup_types')[$type], 'items' => Lookup::ofType($type)->get()]);
    }

    public function store(Request $request, string $type)
    {
        $this->checkType($type);
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'code' => ['nullable', 'alpha_dash', 'max:40', Rule::unique('lookups')->where('type', $type)],
            'sort_order' => 'nullable|integer|min:0|max:999',
            'color' => 'nullable|string|max:20',
        ]);
        Lookup::create($data + [
            'type' => $type,
            'code' => $data['code'] ?? Str::slug($data['name'], '_'),
            'sort_order' => $data['sort_order'] ?? 0,
            'requires_site_visit' => $request->boolean('requires_site_visit', true),
            'is_active' => true,
        ]);

        return back()->with('success', 'Item added.');
    }

    public function update(Request $request, Lookup $lookup)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'sort_order' => 'nullable|integer|min:0|max:999',
            'color' => 'nullable|string|max:20',
        ]);
        $lookup->update($data + [
            'is_active' => $request->boolean('is_active'),
            'requires_site_visit' => $request->boolean('requires_site_visit'),
        ]);

        return back()->with('success', 'Item updated.');
    }
}
