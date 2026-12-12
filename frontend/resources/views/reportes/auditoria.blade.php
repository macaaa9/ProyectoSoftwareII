@extends('layouts.app')

@section('title', 'Kardex | Papiers')
@section('seccion', 'Kardex')

@section('content')

@php
    $tipos = ['ENTRADA' => 'Entrada', 'SALIDA' => 'Salida', 'AJUSTE' => 'Ajuste', 'TRASLADO' => 'Traslado entre bodegas', 'RECEPCION_MERCANCIA' => 'Recepción de mercancía', 'DEVOLUCION_CLIENTE' => 'Devolución de cliente', 'DEVOLUCION_PROVEEDOR' => 'Devolución a proveedor',
        'ORDEN_CREADA' => 'Orden creada', 'ORDEN_ENVIADA' => 'Orden enviada', 'ORDEN_CANCELADA' => 'Orden cancelada'];
    $nivelTipo = ['ENTRADA' => 'ok', 'RECEPCION_MERCANCIA' => 'ok', 'DEVOLUCION_CLIENTE' => 'ok', 'SALIDA' => 'info', 'TRASLADO' => 'info', 'AJUSTE' => 'warn', 'DEVOLUCION_PROVEEDOR' => 'crit'];
    $hayFiltros = ! empty($filtros['producto']) || ! empty($filtros['tipo']);
@endphp

<x-page-header titulo="Kardex · auditoría" descripcion="Quién, cuándo y qué se hizo sobre el inventario y las órdenes de compra. Bitácora inmutable de ms-auditoria." />

<form method="GET" action="{{ route('reportes.auditoria') }}" class="card toolbar" role="search">
    <label class="field" style="max-width: 190px; flex-basis: 170px">
        <span class="sr-only">ID de producto</span>
        <x-icon name="package" :size="18" />
        <input type="number" min="1" name="producto" value="{{ $filtros['producto'] ?? '' }}" class="input" placeholder="ID producto">
    </label>

    <label>
        <span class="sr-only">Tipo de operación</span>
        <select name="tipo" class="select">
            <option value="">Todos los tipos</option>
            @foreach ($tipos as $valor => $texto)
                <option value="{{ $valor }}" @selected(($filtros['tipo'] ?? null) === $valor)>{{ $texto }}</option>
            @endforeach
        </select>
    </label>

    <div class="toolbar__end">
        @if ($hayFiltros)
            <a href="{{ route('reportes.auditoria') }}" class="btn btn--ghost">Limpiar</a>
        @endif
        <button type="submit" class="btn btn--primary">Filtrar</button>
    </div>
</form>

@if (! empty($apiError))

    <div class="card">
        <x-estado tipo="error" titulo="No fue posible consultar la auditoría"
                  mensaje="ms-auditoria no respondió. Inténtalo de nuevo en unos segundos." :reintentar="true" />
    </div>

@else

    <section class="card" aria-label="Movimientos de inventario">
        <div class="card__head">
            <div>
                <h2 class="card__title">{{ number_format($total, 0, ',', '.') }} {{ $total === 1 ? 'registro' : 'registros' }}</h2>
                <p class="card__sub">Las fechas se muestran en hora UTC. En las órdenes, las cantidades son unidades pedidas, no stock</p>
            </div>
        </div>

        <div class="card__body card__body--flush">
            @if (count($filas) > 0)
                <div class="table-wrap">
                    <table class="table table--dense">
                        <thead>
                            <tr>
                                <th>Fecha y hora (UTC)</th><th>Operación</th><th>Producto</th>
                                <th class="r">Cant. anterior</th><th class="r">Cant. movida</th>
                                <th>Motivo</th><th>Referencia</th><th>Origen</th><th>Usuario</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($filas as $f)
                                @php
                                    $momento = explode(' ', str_replace(['T', 'Z'], [' ', ''], $f['fecha_hora'] ?? '-'), 2);
                                    $op = preg_replace('/^MOVIMIENTO_/', '', $f['tipo_operacion'] ?? '');
                                @endphp
                                <tr>
                                    <td>
                                        <div class="when">
                                            <span class="cell-name">{{ $momento[0] }}</span>
                                            @if (isset($momento[1]))<small>{{ $momento[1] }}</small>@endif
                                        </div>
                                    </td>
                                    <td><span class="badge badge--{{ $nivelTipo[$op] ?? 'neutral' }}">{{ $tipos[$op] ?? str_replace('_', ' ', $op ?: '-') }}</span></td>
                                    <td><span class="code">{{ $f['producto_id'] ?? '-' }}</span></td>
                                    <td class="r">{{ $f['cantidad_anterior'] ?? '-' }}</td>
                                    <td class="r cell-name">{{ $f['cantidad_modificada'] ?? '-' }}</td>
                                    <td class="motivo">{{ $f['motivo'] ?? '-' }}</td>
                                    <td class="cell-muted nowrap">{{ $f['referencia'] ?? '-' }}</td>
                                    <td class="nowrap">{{ $f['servicio_origen'] ?? '-' }}</td>
                                    <td class="cell-muted">{{ $f['usuario_id'] ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if (($paginas ?? 1) > 1)
                    <div class="table-foot">
                        <span>Página {{ $pagina }} de {{ $paginas }}</span>
                        @include('reportes._paginacion')
                    </div>
                @endif
            @else
                <x-estado titulo="No hay registros con esos filtros" mensaje="Prueba con otro producto o tipo de operación.">
                    <a href="{{ route('reportes.auditoria') }}" class="btn btn--ghost btn--sm">Quitar filtros</a>
                </x-estado>
            @endif
        </div>
    </section>

@endif

@endsection
