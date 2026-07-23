@props([
    'label'       => null,
    'name'        => '',
    'type'        => 'text',
    'placeholder' => '',
    'required'    => false,
    'hint'        => null,
])

<div>
    @if ($label)
        <label for="{{ $name }}" class="form-label">
            {{ $label }}
            @if($required) <span style="color:var(--color-danger);">*</span> @endif
        </label>
    @endif

    <input
        type="{{ $type }}"
        id="{{ $name }}"
        name="{{ $name }}"
        placeholder="{{ $placeholder }}"
        {{ $required ? 'required' : '' }}
        class="form-input {{ $errors->has($name) ? 'error' : '' }}"
        value="{{ old($name) }}"
        {{ $attributes }}
    >

    @if ($hint && !$errors->has($name))
        <p style="font-size:.75rem;color:var(--color-text-muted);margin-top:.25rem;">{{ $hint }}</p>
    @endif

    @error($name)
        <p style="font-size:.75rem;color:var(--color-danger);margin-top:.25rem;">{{ $message }}</p>
    @enderror
</div>
