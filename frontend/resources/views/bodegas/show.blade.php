@extends('layouts.app')

@section('title', $bodega['name'] . ' | Papiers')
@section('seccion', 'Bodegas')

@section('content')
@php $n = fn ($v) => number_format((float) $v, 0, ',', '.'); @endphp

<a class="back" href="{{ route('bodegas.index') }}"><x-icon name="arrow-left" :size="16" /> Volver a bodegas</a>

<x-page-header :titulo="$bodega['name']" :descripcion="(($bodega['location'] ?? '') ?: 'Sin dirección') . ($bodega['active'] ? '' : ' · Bodega inactiva')">
    <x-slot:acciones>
        @if (session('user.role') === 'Administrator')
            <a class="btn btn--ghost" href="{{ route('bodegas.edit', $bodega['id']) }}"><x-icon name="pencil" :size="17" /> Editar</a>
        @endif
    </x-slot:acciones>
</x-page-header>

<section class="card" aria-labelledby="t-stock">
    <div class="card__head">
        <div>
            <h2 class="card__title" id="t-stock">{{ $n($bodega['units'] ?? 0) }} unidades de {{ $n($bodega['products_count'] ?? 0) }} {{ ($bodega['products_count'] ?? 0) === 1 ? 'producto' : 'productos' }}</h2>
            <p class="card__sub">Para trasladar unidades, abre el producto</p>
        </div>
    </div>
    <div class="card__body card__body--flush">
        @if (count($bodega['stocks'] ?? []) > 0)
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Código</th><th>Producto</th><th class="r">Unidades</th></tr></thead>
                    <tbody>
                        @foreach ($bodega['stocks'] as $s)
                            @php $p = $productos[$s['product_id']] ?? null; @endphp
                            <tr>
                                <td><span class="code">{{ $p['code'] ?? '-' }}</span></td>
                                <td><a class="row-link" href="{{ route('products.show', $s['product_id']) }}">{{ $p['name'] ?? 'Producto ' . $s['product_id'] }}</a></td>
                                <td class="r cell-name">{{ $n($s['quantity']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <x-estado titulo="Bodega vacía" mensaje="Abre un producto y trasládale unidades desde otra bodega." />
        @endif
    </div>
</section>

@endsection
