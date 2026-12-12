@props(['estado' => null])
@php
    [$nivel, $texto] = [
        'pending' => ['neutral', 'Borrador'],
        'sent' => ['info', 'Enviada'],
        'partially_received' => ['warn', 'Recibida en parte'],
        'received' => ['ok', 'Recibida'],
        'cancelled' => ['crit', 'Cancelada'],
    ][$estado] ?? ['neutral', $estado ?? '-'];
@endphp
<span {{ $attributes->class(['badge', 'badge--' . $nivel]) }}>{{ $texto }}</span>
