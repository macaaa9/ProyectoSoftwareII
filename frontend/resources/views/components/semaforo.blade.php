{{-- Estado del stock (RF15, RF18): verde disponible, amarillo stock bajo, rojo agotado. Lo calcula ms-inventory. --}}
@props(['estado' => null])
@php
    [$nivel, $texto] = [
        'disponible' => ['ok', 'Disponible'],
        'stock_bajo' => ['warn', 'Stock bajo'],
        'agotado' => ['crit', 'Agotado'],
    ][$estado] ?? ['neutral', 'Sin inventario'];
@endphp
<span {{ $attributes->class(['badge', 'badge--' . $nivel]) }}>{{ $texto }}</span>
