@props([
    'name' => null,
    'label' => null,
    'required' => false,
    'hint' => null,
])

<div {{ $attributes->merge(['style' => 'display:flex;flex-direction:column;gap:.4rem;']) }}>
    @if($label)
        <label @if($name) for="{{ $name }}" @endif class="form-label" style="margin:0;">
            {{ $label }}
            @if($required)
                <span style="color:var(--color-danger);">*</span>
            @endif
        </label>
    @endif

    {{ $slot }}

    @if($hint)
        <p style="font-size:.75rem;color:var(--color-text-muted);margin:0;line-height:1.5;">{{ $hint }}</p>
    @endif

    @if($name)
        @error($name)
            <span class="form-error">{{ $message }}</span>
        @enderror
    @endif
</div>
