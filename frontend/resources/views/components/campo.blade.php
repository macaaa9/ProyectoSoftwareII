{{-- Campo de formulario con etiqueta, ayuda y error. tipo: text | number | email | password | textarea --}}
@props(['nombre', 'etiqueta', 'tipo' => 'text', 'valor' => null, 'ayuda' => null, 'requerido' => false, 'sinOld' => false])
@php
    $invalido = $errors->has($nombre);
    $actual = $sinOld ? $valor : old($nombre, $valor);
@endphp
<div class="fgroup">
    <label class="label" for="f-{{ $nombre }}">{{ $etiqueta }}@if ($requerido)<span class="req" aria-hidden="true"> *</span>@endif</label>

    @if ($tipo === 'textarea')
        <textarea id="f-{{ $nombre }}" name="{{ $nombre }}" class="textarea {{ $invalido ? 'is-invalid' : '' }}" {{ $attributes }}>{{ $actual }}</textarea>
    @else
        <input id="f-{{ $nombre }}" type="{{ $tipo }}" name="{{ $nombre }}" value="{{ $tipo === 'password' ? '' : $actual }}"
               class="input {{ $invalido ? 'is-invalid' : '' }}" {{ $attributes }} @if ($requerido) required @endif>
    @endif

    @if ($invalido)
        <p class="field-error" role="alert">{{ $errors->first($nombre) }}</p>
    @elseif ($ayuda)
        <p class="help">{{ $ayuda }}</p>
    @endif
</div>
