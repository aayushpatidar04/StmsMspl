<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NotificationTemplate;
use App\Support\NotificationEvents;
use Illuminate\Http\Request;

class TemplateController extends Controller
{
    public function index()
    {
        $existing = NotificationTemplate::all()->keyBy(fn ($t) => $t->event.'.'.$t->channel);
        $rows = [];
        foreach (NotificationEvents::EVENTS as $event => [$label, $channels]) {
            foreach ($channels as $ch) {
                if ($ch === 'dashboard') {
                    continue;
                }
                $key = "{$event}.{$ch}";
                $def = NotificationEvents::DEFAULTS[$key] ?? [null, ''];
                $rows[$key] = $existing[$key] ?? new NotificationTemplate(['event' => $event, 'channel' => $ch, 'subject' => $def[0], 'body' => $def[1], 'is_active' => true]);
                $rows[$key]->label = $label;
            }
        }

        return view('admin.templates', compact('rows'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'key' => 'required|string',
            'subject' => 'nullable|string|max:250',
            'body' => 'required|string|max:5000',
            'wa_template_name' => 'nullable|alpha_dash|max:100',
            'wa_template_lang' => 'nullable|string|max:10',
        ]);
        [$event, $channel] = explode('.', $data['key']) + [null, null];
        abort_unless(isset(NotificationEvents::EVENTS[$event]) && in_array($channel, ['email', 'whatsapp'], true), 422);
        NotificationTemplate::updateOrCreate(['event' => $event, 'channel' => $channel], [
            'subject' => $data['subject'] ?? null, 'body' => $data['body'],
            'wa_template_name' => $data['wa_template_name'] ?? null, 'wa_template_lang' => $data['wa_template_lang'] ?? null,
            'is_active' => true,
        ]);

        return back()->with('success', 'Template saved.');
    }
}
