@include('partials.field', [
    'name' => $name ?? 'assigned_to', 'label' => $label ?? __('Assigned Staff'), 'type' => 'select', 'col' => $col ?? 'col-md-6',
    'value' => isset($value) && is_numeric($value) ? uid_of(\App\Models\User::class, $value) : ($value ?? null), 'options' => $staff->mapWithKeys(fn ($s) => [$s->unique_id => $s->name . ' (' . $s->roleLabel() . ')'])->all(),
    'required' => $required ?? false,
])
