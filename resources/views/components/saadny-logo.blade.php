@props(['size' => 40, 'color' => 'gradient'])

<img src="{{ asset('logo/saadny-logo.svg') }}"
     alt="ساعدني"
     style="height: {{ $size }}px; width: auto; display: block;"
     {{ $attributes }}>

