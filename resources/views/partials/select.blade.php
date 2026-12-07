{{-- Filter dropdown: $name, $label, $options (collection with id/name), optional $col, $value --}}
<div class="{{ $col ?? 'col-md-3' }}">
    <label class="form-label small">{{ $label }}</label>
    <select name="{{ $name }}" class="form-select form-select-sm">
        <option value="">All</option>
        @foreach($options as $o)
            <option value="{{ $o->id }}" @selected((string) ($value ?? request($name)) === (string) $o->id)>{{ $o->name }}{{ isset($o->code) && $o instanceof \App\Models\Branch ? ' ('.$o->code.')' : '' }}</option>
        @endforeach
    </select>
</div>
