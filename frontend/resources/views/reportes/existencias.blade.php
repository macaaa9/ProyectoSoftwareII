@extends('layouts.app')

@section('title', 'Existencias | Papiers')
@section('seccion', 'Existencias')

@section('content')

@php
    $q = $filtros['q'] ?? '';
    $bodega = $filtros['bodega'] ?? null;
    $estadoActual = $filtros['estado'] ?? null;
    $pestanas = ['' => 'Todos', 'disponible' => 'Disponible', 'stock_bajo' => 'Stock bajo', 'agotado' => 'Agotado'];
    $etiquetas = ['disponible' => 'Disponible', 'stock_bajo' => 'Stock bajo', 'agotado' => 'Agotado'];
    $niveles = ['disponible' => 'ok', 'stock_bajo' => 'warn', 'agotado' => 'crit'];
    $dinero = fn ($n) => number_format((float) $n, 0, ',', '.');
@endphp

<x-page-header titulo="Existencias" descripcion="Stock por producto y bodega. Se actualiza con los eventos de RabbitMQ (ms-reportes)." />

<form method="GET" action="{{ route('reportes.existencias') }}" class="card toolbar" role="search">
    @if ($estadoActual)
        <input type="hidden" name="estado" value="{{ $estadoActual }}">
    @endif

    <div class="segmented" role="group" aria-label="Filtrar por estado">
        @foreach ($pestanas as $valor => $texto)
            <a href="{{ route('reportes.existencias', array_filter(['q' => $q ?: null, 'estado' => $valor ?: null, 'bodega' => $bodega])) }}"
               class="{{ ($estadoActual ?? '') === $valor ? 'is-on' : '' }}"
               @if (($estadoActual ?? '') === $valor) aria-current="true" @endif>{{ $texto }}</a>
        @endforeach
    </div>

    <label class="field">
        <span class="sr-only">Buscar por nombre o código</span>
        <x-icon name="search" :size="18" />
        <input type="search" name="q" value="{{ $q }}" class="input" placeholder="Buscar por nombre o código">
    </label>

    @if (count($bodegas) > 1)
        <label>
            <span class="sr-only">Bodega</span>
            <select name="bodega" class="select">
                <option value="">Todas las bodegas</option>
                @foreach ($bodegas as $id => $nombre)
                    <option value="{{ $id }}" @selected((int) $bodega === (int) $id)>{{ $nombre }}</option>
                @endforeach
            </select>
        </label>
    @endif

    <div class="toolbar__end">
        @if ($q || $estadoActual || $bodega)
            <a href="{{ route('reportes.existencias') }}" class="btn btn--ghost">Limpiar</a>
        @endif
        <button type="submit" class="btn btn--primary">Filtrar</button>
    </div>
</form>

@if (! empty($apiError))

    <div class="card">
        <x-estado tipo="error" titulo="No fue posible consultar las existencias"
                  mensaje="ms-reportes no respondió. Inténtalo de nuevo en unos segundos." :reintentar="true" />
    </div>

@else

    <section class="card" aria-label="Existencias por producto y bodega">
        <div class="card__head">
            <div>
                <h2 class="card__title">{{ $dinero($total) }} {{ $total === 1 ? 'registro' : 'registros' }}</h2>
                <p class="card__sub">{{ $dinero($resumen['unidades_totales'] ?? 0) }} unidades en total</p>
            </div>
        </div>

        <div class="card__body card__body--flush">
            @if (count($filas) > 0)
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Código</th><th>Producto</th><th>Bodega</th><th class="r">Cantidad</th><th>Estado</th><th class="r">Precio</th><th class="r">Valor</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($filas as $f)
                                @php
                                    $estado = $f['estado'] ?? '';
                                    $nivel = $niveles[$estado] ?? 'neutral';
                                @endphp
                                <tr>
                                    <td><span class="code">{{ $f['codigo'] ?? '-' }}</span></td>
                                    <td class="cell-name">{{ $f['nombre'] ?? '-' }}</td>
                                    <td class="cell-muted">{{ isset($f['bodega_id']) ? ($bodegas[$f['bodega_id']] ?? 'Bodega ' . $f['bodega_id']) : '-' }}</td>
                                    <td class="r cell-name">{{ $dinero($f['cantidad'] ?? 0) }}</td>
                                    <td><span class="badge badge--{{ $nivel }}">{{ $etiquetas[$estado] ?? str_replace('_', ' ', $estado ?: '-') }}</span></td>
                                    <td class="r">$ {{ $dinero($f['precio'] ?? 0) }}</td>
                                    <td class="r cell-name">$ {{ $dinero($f['valor'] ?? 0) }}</td>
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
                <x-estado titulo="No hay existencias con esos filtros" mensaje="Prueba con otro estado o con un nombre o código distinto.">
                    <a href="{{ route('reportes.existencias') }}" class="btn btn--ghost btn--sm">Quitar filtros</a>
                </x-estado>
            @endif
        </div>
    </section>

@endif

@endsection
