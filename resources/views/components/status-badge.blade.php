@props(['status', 'label' => null])

@php
    $class = method_exists($status, 'badgeClass') ? $status->badgeClass() : 'secondary';
    $text = $label ?? (method_exists($status, 'label') ? $status->label() : (string) $status);
@endphp

<span {{ $attributes->merge(['class' => 'badge-soft '.$class]) }}>{{ $text }}</span>
