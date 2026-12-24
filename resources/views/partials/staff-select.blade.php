@include('partials.field', [
    'name' => $name ?? 'assigned_to', 'label' => $label ?? __('Assigned Staff'), 'type' => 'select', 'col' => $col ?? 'col-md-6',
    'value' => $value ?? null, 'options' => $staff->mapWithKeys(fn ($s) => [$s->id => $s->name . ' (' . $s->roleLabel() . ')'])->all(),
    'required' => $required ?? false,
])
