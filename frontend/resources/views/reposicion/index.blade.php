@extends('layouts.app')

@section('title', 'Reposición | Papiers')
@section('seccion', 'Reposición')

@section('content')
@php
    $n = fn ($v) => number_format((float) $v, 0, ',', '.');
    $esAdmin = session('user.role') === 'Administrator';
    $agotados = collect($filas)->where('inventario.status', 'agotado')->count();
    $sugeridas = collect($filas)->sum('inventario.suggested_quantity');
    $sinMaximo = collect($filas)->whereNull('inventario.maximum_stock')->count();
@endphp

<x-page-header titulo="Reposición" descripcion="Productos agotados o con stock bajo. Cantidad sugerida = stock máximo − stock actual.">
    <x-slot:acciones>
        @if ($esAdmin && $sugeridas > 0)
            <a class="btn btn--primary" href="{{ route('ordenes.create', ['reponer' => 1]) }}"><x-icon name="plus" :size="18" /> Crear orden con lo sugerido</a>
        @endif
    </x-slot:acciones>
</x-page-header>

@if ($apiError)
    <div class="card">
        <x-estado tipo="error" titulo="No fue posible consultar la reposición"
                  mensaje="Revisa la conexión con el API Gateway e inténtalo de nuevo." :reintentar="true" />
    </div>
@elseif (count($filas) === 0)
    <div class="card">
        <x-estado titulo="Nada por reponer" mensaje="Todos los productos activos están por encima de su stock mínimo." />
    </div>
@else
    @if ($sinMaximo > 0)
        <div class="notice">
            <x-icon name="alert" :size="20" />
            <span>{{ $sinMaximo }} {{ $sinMaximo === 1 ? 'producto no tiene' : 'productos no tienen' }} stock máximo, por eso no se puede calcular su sugerencia.{{ $esAdmin ? ' Defínelo en la ficha del producto.' : '' }}</span>
        </div>
    @endif

    <section class="card" aria-label="Productos por reponer">
        <div class="card__head">
            <div>
                <h2 class="card__title">{{ count($filas) }} {{ count($filas) === 1 ? 'producto por reponer' : 'productos por reponer' }}</h2>
                <p class="card__sub">{{ $agotados }} {{ $agotados === 1 ? 'agotado' : 'agotados' }} · {{ count($filas) - $agotados }} con stock bajo · {{ $n($sugeridas) }} unidades sugeridas</p>
            </div>
        </div>
        <div class="card__body card__body--flush">
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Código</th><th>Producto</th><th>Estado</th><th class="r">Stock actual</th><th class="r">Mínimo</th><th class="r">Máximo</th><th class="r">Cantidad sugerida</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($filas as $f)
                            @php $inv = $f['inventario']; $p = $f['producto']; @endphp
                            <tr>
                                <td><span class="code">{{ $p['code'] ?? '-' }}</span></td>
                                <td><a class="row-link" href="{{ route('products.show', $p['id']) }}">{{ $p['name'] ?? '-' }}</a></td>
                                <td><x-semaforo :estado="$inv['status']" /></td>
                                <td class="r">{{ $n($inv['quantity']) }}</td>
                                <td class="r">{{ $n($inv['minimum_stock']) }}</td>
                                <td class="r">{{ $inv['maximum_stock'] === null ? '—' : $n($inv['maximum_stock']) }}</td>
                                <td class="r cell-name">
                                    @if ($inv['suggested_quantity'] !== null)
                                        {{ $n($inv['suggested_quantity']) }} {{ $p['unit'] ?? '' }}
                                    @else
                                        <span class="cell-muted">Falta el máximo</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>
@endif

@endsection
