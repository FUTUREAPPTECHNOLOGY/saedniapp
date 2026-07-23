@props([
    'name',
    'label' => null,
    'value' => null,
    'required' => false,
    'hint' => null,
    'rows' => 3,
])

<x-forms.field :name="$name" :label="$label" :required="$required" :hint="$hint">
    <textarea
        id="{{ $name }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @required($required)
        {{ $attributes->merge(['class' => 'form-input']) }}
    >{{ old($name, $value) }}</textarea>
</x-forms.field>
