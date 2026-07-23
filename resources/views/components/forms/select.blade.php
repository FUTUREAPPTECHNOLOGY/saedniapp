@props([
    'name',
    'label' => null,
    'required' => false,
    'hint' => null,
])

<x-forms.field :name="$name" :label="$label" :required="$required" :hint="$hint">
    <select
        id="{{ $name }}"
        name="{{ $name }}"
        @required($required)
        {{ $attributes->merge(['class' => 'form-input']) }}
    >
        {{ $slot }}
    </select>
</x-forms.field>
