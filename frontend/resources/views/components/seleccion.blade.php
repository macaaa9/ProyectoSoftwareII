{{-- Lista desplegable. $opciones: [valor => texto] --}}
@props(['nombre', 'etiqueta', 'opciones' => [], 'valor' => null, 'vacio' => null, 'ayuda' => null, 'requerido' => false])
@php
    $invalido = $errors->has($nombre);
    $actual = (string) old($nombre, $valor);
@endphp
<div class="fgroup">
    <label class="label" for="f-{{ $nombre }}">{{ $etiqueta }}@if ($requerido)<span class="req" aria-hidden="true"> *</span>@endif</label>

    <select id="f-{{ $nombre }}" name="{{ $nombre }}" class="select {{ $invalido ? 'is-invalid' : '' }}" {{ $attributes }} @if ($requerido) required @endif>
        @if ($vacio !== null)
            <option value="">{{ $vacio }}</option>
        @endif
        @foreach ($opciones as $v => $texto)
            <option value="{{ $v }}" @selected((string) $v === $actual)>{{ $texto }}</option>
        @endforeach
    </select>

    @if ($invalido)
        <p class="field-error" role="alert">{{ $errors->first($nombre) }}</p>
    @elseif ($ayuda)
        <p class="help">{{ $ayuda }}</p>
    @endif
</div>
