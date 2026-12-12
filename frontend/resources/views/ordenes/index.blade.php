@extends('layouts.app')

@section('title', 'Órdenes de compra | Papiers')
@section('seccion', 'Órdenes de compra')

@section('content')
@php
    $esAdmin = session('user.role') === 'Administrator';
    $n = fn ($v) => number_format((float) $v, 0, ',', '.');
@endphp

<x-page-header titulo="Órdenes de compra" descripcion="Pedidos a proveedores. Al recibir la mercancía, el stock se actualiza solo.">
    <x-slot:acciones>
        @if ($esAdmin)
            <a class="btn btn--primary" href="{{ route('ordenes.create') }}"><x-icon name="plus" :size="18" /> Nueva orden</a>
        @endif
    </x-slot:acciones>
</x-page-header>

<form method="GET" action="{{ route('ordenes.index') }}" class="card toolbar" role="search">
    <label>
        <span class="sr-only">Estado de la orden</span>
        <select name="estado" class="select">
            <option value="">Todos los estados</option>
            @foreach (\App\Http\Controllers\OrdenController::ESTADOS as $valor => $texto)
                <option value="{{ $valor }}" @selected($estado === $valor)>{{ $texto }}</option>
            @endforeach
        </select>
    </label>
    <div class="toolbar__end">
        @if ($estado)
            <a href="{{ route('ordenes.index') }}" class="btn btn--ghost">Limpiar</a>
        @endif
        <button type="submit" class="btn btn--primary">Filtrar</button>
    </div>
</form>

@if (! empty($apiError))
    <div class="card">
        <x-estado tipo="error" titulo="No fue posible consultar las órdenes"
                  mensaje="ms-purchase no respondió. Inténtalo de nuevo en unos segundos." :reintentar="true" />
    </div>
@else
    <section class="card" aria-label="Listado de órdenes">
        <div class="card__head">
            <div><h2 class="card__title">{{ $n($total) }} {{ $total === 1 ? 'orden' : 'órdenes' }}</h2></div>
        </div>
        <div class="card__body card__body--flush">
            @if (count($ordenes) > 0)
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Orden</th><th>Proveedor</th><th>Fecha</th><th>Estado</th><th class="r">Total</th></tr></thead>
                        <tbody>
                            @foreach ($ordenes as $o)
                                <tr>
                                    <td><a class="row-link" href="{{ route('ordenes.show', $o['id']) }}">OC-{{ $o['id'] }}</a></td>
                                    <td>{{ $o['supplier']['name'] ?? '-' }}</td>
                                    <td class="cell-muted">{{ substr($o['created_at'] ?? '-', 0, 10) }}</td>
                                    <td><x-estado-orden :estado="$o['status']" /></td>
                                    <td class="r cell-name nowrap">$ {{ $n($o['total']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($paginas > 1)
                    <div class="table-foot"><span>Página {{ $pagina }} de {{ $paginas }}</span><x-pager :pagina="$pagina" :paginas="$paginas" param="page" /></div>
                @endif
            @else
                <x-estado titulo="No hay órdenes" :mensaje="$estado ? 'Prueba con otro estado.' : 'Puedes crear una desde aquí o desde Reposición.'" />
            @endif
        </div>
    </section>
@endif

@endsection
