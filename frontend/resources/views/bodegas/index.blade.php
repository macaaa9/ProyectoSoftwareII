@extends('layouts.app')

@section('title', 'Bodegas | Papiers')
@section('seccion', 'Bodegas')

@section('content')
@php
    $esAdmin = session('user.role') === 'Administrator';
    $n = fn ($v) => number_format((float) $v, 0, ',', '.');
@endphp

<x-page-header titulo="Bodegas" descripcion="Dónde está guardado el stock. Las compras entran por la bodega principal y desde ahí se trasladan." />

@if (! empty($apiError))
    <div class="card">
        <x-estado tipo="error" titulo="No fue posible consultar las bodegas"
                  mensaje="ms-inventory no respondió. Inténtalo de nuevo en unos segundos." :reintentar="true" />
    </div>
@else
    <div class="{{ $esAdmin ? 'split' : '' }}" @if ($esAdmin) style="grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr)" @endif>

        <section class="card" aria-labelledby="t-bodegas">
            <div class="card__head">
                <div><h2 class="card__title" id="t-bodegas">{{ count($bodegas) }} {{ count($bodegas) === 1 ? 'bodega' : 'bodegas' }}</h2></div>
            </div>
            <div class="card__body card__body--flush">
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Nombre</th><th class="r">Productos</th><th class="r">Unidades</th><th>Estado</th><th class="r">Acciones</th></tr></thead>
                        <tbody>
                            @foreach ($bodegas as $b)
                                <tr>
                                    <td>
                                        <a class="row-link" href="{{ route('bodegas.show', $b['id']) }}">{{ $b['name'] }}</a>
                                        @if (! empty($b['location']))<br><small class="cell-muted">{{ $b['location'] }}</small>@endif
                                    </td>
                                    <td class="r">{{ $n($b['products_count'] ?? 0) }}</td>
                                    <td class="r cell-name">{{ $n($b['units'] ?? 0) }}</td>
                                    <td><span class="badge badge--{{ $b['active'] ? 'ok' : 'neutral' }}">{{ $b['active'] ? 'Activa' : 'Inactiva' }}</span></td>
                                    <td>
                                        <div class="row-actions">
                                            <a class="icon-action" href="{{ route('bodegas.show', $b['id']) }}" title="Ver su stock" aria-label="Ver stock de {{ $b['name'] }}"><x-icon name="eye" :size="17" /></a>
                                            @if ($esAdmin)
                                                <a class="icon-action" href="{{ route('bodegas.edit', $b['id']) }}" title="Editar" aria-label="Editar {{ $b['name'] }}"><x-icon name="pencil" :size="17" /></a>
                                                @if (! $b['active'])
                                                    <form method="POST" action="{{ route('bodegas.activate', $b['id']) }}">
                                                        @csrf
                                                        <button type="submit" class="icon-action icon-action--ok" title="Reactivar" aria-label="Reactivar {{ $b['name'] }}"><x-icon name="power" :size="17" /></button>
                                                    </form>
                                                @elseif (! $b['main'])
                                                    <form method="POST" action="{{ route('bodegas.destroy', $b['id']) }}"
                                                          data-confirm-titulo="¿Desactivar bodega?"
                                                          data-confirm="«{{ $b['name'] }}» no podrá recibir productos. Debe estar vacía. Podrás reactivarla después."
                                                          data-confirm-boton="Desactivar">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="icon-action icon-action--danger" title="Desactivar" aria-label="Desactivar {{ $b['name'] }}"><x-icon name="power" :size="17" /></button>
                                                    </form>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        @if ($esAdmin)
            <section class="card" aria-labelledby="t-nueva">
                <div class="card__head"><div><h2 class="card__title" id="t-nueva">Nueva bodega</h2></div></div>
                <div class="card__body">
                    <form method="POST" action="{{ route('bodegas.store') }}" class="form">
                        @csrf
                        <x-errores-generales />
                        @include('bodegas._campos', ['bodega' => null])
                        <button type="submit" class="btn btn--primary" style="width: 100%"><x-icon name="plus" :size="18" /> Crear bodega</button>
                    </form>
                </div>
            </section>
        @endif

    </div>
@endif

@endsection
