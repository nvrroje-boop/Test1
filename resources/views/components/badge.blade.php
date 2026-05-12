@props([
    'type' => 'default',
    'class' => '',
])
<span {{ $attributes->merge(['class' => "x-badge x-badge--$type $class"]) }}>
    {{ $slot }}
</span>
