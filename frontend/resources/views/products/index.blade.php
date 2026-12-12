@extends('layouts.app')

@section('title', 'Productos | Papiers')
@section('seccion', 'Productos')

@section('content')

@php
    $esAdmin = session('user.role') === 'Administrator';
    $inactivos = ($estado ?? 'activos') === 'inactivos';
    $opcionesCategoria = [];
    foreach (($categorias ?? []) as $c) { $opcionesCategoria[$c['id']] = $c['name']; }
    $hayFiltros = $q !== '' || ! empty($categoria) || $proveedor || $semaforo || $inactivos;
    $opcionesSemaforo = ['disponible' => 'Disponible', 'stock_bajo' => 'Stock bajo', 'agotado' => 'Agotado'];
    $num = fn ($v) => number_format((float) $v, 0, ',', '.');
@endphp

<x-page-header titulo="Productos" descripcion="Catálogo de ms-catalog. Busca, consulta el stock y administra tus productos.">
    <x-slot:acciones>
        @if ($esAdmin)
            <a class="btn btn--primary" href="{{ route('products.create') }}"><x-icon name="plus" :size="18" /> Nuevo producto</a>
        @endif
    </x-slot:acciones>
</x-page-header>

<form method="GET" action="{{ route('products.index') }}" class="card toolbar" role="search">
    <div class="segmented" role="group" aria-label="Estado del producto">
        <a href="{{ route('products.index', array_filter(['q' => $q ?: null, 'categoria' => $categoria ?: null, 'proveedor' => $proveedor ?: null, 'semaforo' => $semaforo])) }}" class="{{ ! $inactivos ? 'is-on' : '' }}">Activos</a>
        <a href="{{ route('products.index', array_filter(['q' => $q ?: null, 'categoria' => $categoria ?: null, 'proveedor' => $proveedor ?: null, 'semaforo' => $semaforo, 'estado' => 'inactivos'])) }}" class="{{ $inactivos ? 'is-on' : '' }}">Inactivos</a>
    </div>
    @if ($inactivos)
        <input type="hidden" name="estado" value="inactivos">
    @endif

    <label class="field">
        <span class="sr-only">Buscar productos</span>
        <x-icon name="search" :size="18" />
        <input type="search" name="q" value="{{ $q }}" class="input" placeholder="Buscar por nombre o código">
    </label>

    <label>
        <span class="sr-only">Categoría</span>
        <select name="categoria" class="select">
            <option value="">Todas las categorías</option>
            @foreach ($opcionesCategoria as $id => $nombre)
                <option value="{{ $id }}" @selected((int) $categoria === (int) $id)>{{ $nombre }}</option>
            @endforeach
        </select>
    </label>

    <label>
        <span class="sr-only">Proveedor</span>
        <select name="proveedor" class="select">
            <option value="">Todos los proveedores</option>
            @foreach ($proveedores as $id => $nombre)
                <option value="{{ $id }}" @selected((int) $proveedor === (int) $id)>{{ $nombre }}</option>
            @endforeach
        </select>
    </label>

    <label>
        <span class="sr-only">Estado del stock</span>
        <select name="semaforo" class="select">
            <option value="">Todo el stock</option>
            @foreach ($opcionesSemaforo as $valor => $texto)
                <option value="{{ $valor }}" @selected($semaforo === $valor)>{{ $texto }}</option>
            @endforeach
        </select>
    </label>

    <div class="toolbar__end">
        @if ($hayFiltros)
            <a href="{{ route('products.index') }}" class="btn btn--ghost">Limpiar</a>
        @endif
        <button type="submit" class="btn btn--primary">Buscar</button>
    </div>
</form>

@if (! empty($apiError))

    <div class="card">
        <x-estado tipo="error" titulo="No fue posible consultar los productos"
                  mensaje="Revisa la conexión con el API Gateway e inténtalo de nuevo." :reintentar="true" />
    </div>

@else

    <section class="card" aria-label="Listado de productos">
        <div class="card__head">
            <div>
                <h2 class="card__title">{{ number_format($total, 0, ',', '.') }} {{ $inactivos ? ($total === 1 ? 'producto inactivo' : 'productos inactivos') : ($total === 1 ? 'producto' : 'productos') }}</h2>
                @if ($q !== '')
                    <p class="card__sub">Resultados para «{{ $q }}»</p>
                @endif
            </div>
        </div>

        <div class="card__body card__body--flush">
            @if (count($productos) > 0)
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Código</th><th>Nombre</th><th>Categoría</th><th>Unidad</th><th class="r">Precio</th><th class="r">Stock</th><th>Estado</th><th class="r">Reponer</th><th class="r">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($productos as $p)
                                @php $inv = $inventario[$p['id']] ?? null; @endphp
                                <tr class="{{ $inactivos ? 'is-inactive' : '' }}">
                                    <td><span class="code">{{ $p['code'] ?? '-' }}</span></td>
                                    <td><a class="row-link" href="{{ route('products.show', $p['id']) }}">{{ $p['name'] ?? '-' }}</a></td>
                                    <td>
                                        @if (! empty($p['category']['name']))
                                            <span class="tag">{{ $p['category']['name'] }}</span>
                                        @else
                                            <span class="cell-muted">-</span>
                                        @endif
                                    </td>
                                    <td>{{ $p['unit'] ?? '-' }}</td>
                                    <td class="r cell-name" style="white-space: nowrap">$ {{ number_format((float) ($p['price'] ?? 0), 0, ',', '.') }}</td>
                                    @if ($inventario === null)
                                        <td class="r cell-muted">—</td><td class="cell-muted">No disponible</td><td class="r cell-muted">—</td>
                                    @else
                                        <td class="r cell-name">{{ $inv ? $num($inv['quantity']) : '—' }}</td>
                                        <td><x-semaforo :estado="$inv['status'] ?? null" /></td>
                                        <td class="r">{{ isset($inv['suggested_quantity']) ? $num($inv['suggested_quantity']) : '—' }}</td>
                                    @endif
                                    <td>
                                        <div class="row-actions">
                                            <a class="icon-action" href="{{ route('products.show', $p['id']) }}" title="Ver ficha y stock" aria-label="Ver ficha de {{ $p['name'] ?? 'producto' }}"><x-icon name="eye" :size="17" /></a>
                                            @if ($esAdmin)
                                                <a class="icon-action" href="{{ route('products.edit', $p['id']) }}" title="Editar" aria-label="Editar {{ $p['name'] ?? 'producto' }}"><x-icon name="pencil" :size="17" /></a>
                                                @if ($inactivos)
                                                    <form method="POST" action="{{ route('products.activate', $p['id']) }}">
                                                        @csrf
                                                        <button type="submit" class="icon-action icon-action--ok" title="Reactivar" aria-label="Reactivar {{ $p['name'] ?? 'producto' }}"><x-icon name="power" :size="17" /></button>
                                                    </form>
                                                @else
                                                    <form method="POST" action="{{ route('products.destroy', $p['id']) }}"
                                                          data-confirm-titulo="¿Desactivar producto?"
                                                          data-confirm="«{{ $p['name'] ?? 'El producto' }}» dejará de aparecer en el catálogo activo. Podrás reactivarlo después."
                                                          data-confirm-boton="Desactivar">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="icon-action icon-action--danger" title="Desactivar" aria-label="Desactivar {{ $p['name'] ?? 'producto' }}"><x-icon name="power" :size="17" /></button>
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

                @if ($paginas > 1)
                    <div class="table-foot">
                        <span>Página {{ $pagina }} de {{ $paginas }}</span>
                        <x-pager :pagina="$pagina" :paginas="$paginas" param="page" />
                    </div>
                @endif
            @else
                <x-estado :titulo="$inactivos ? 'No hay productos inactivos' : 'No se encontraron productos'"
                          :mensaje="$q !== '' ? 'Ningún producto coincide con «' . $q . '». Prueba con otro nombre o código.' : ($hayFiltros ? 'Ningún producto cumple los filtros elegidos.' : 'Todavía no hay productos en el catálogo.')">
                    @if ($hayFiltros)
                        <a href="{{ route('products.index') }}" class="btn btn--ghost btn--sm">Ver todos los productos</a>
                    @elseif ($esAdmin)
                        <a href="{{ route('products.create') }}" class="btn btn--primary btn--sm"><x-icon name="plus" :size="16" /> Crear el primer producto</a>
                    @endif
                </x-estado>
            @endif
        </div>
    </section>

@endif

@endsection
