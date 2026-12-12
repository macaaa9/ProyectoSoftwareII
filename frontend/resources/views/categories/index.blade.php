@extends('layouts.app')

@section('title', 'Categorías | Papiers')
@section('seccion', 'Categorías')

@section('content')

@php
    $esAdmin = session('user.role') === 'Administrator';
    $opciones = [];
    foreach (($categorias ?? []) as $c) { $opciones[$c['id']] = $c['name']; }
@endphp

<x-page-header titulo="Categorías" descripcion="Organiza el catálogo en categorías y subcategorías." />

@if (! empty($apiError))

    <div class="card">
        <x-estado tipo="error" titulo="No fue posible consultar las categorías"
                  mensaje="ms-catalog no respondió. Inténtalo de nuevo en unos segundos." :reintentar="true" />
    </div>

@else

    <div class="split" style="grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr)">

        <section class="card" aria-labelledby="t-cats">
            <div class="card__head">
                <div>
                    <h2 class="card__title" id="t-cats">{{ count($categorias) }} {{ count($categorias) === 1 ? 'categoría' : 'categorías' }}</h2>
                    <p class="card__sub">Se pueden eliminar las que no tienen productos ni subcategorías</p>
                </div>
            </div>
            <div class="card__body card__body--flush">
                @if (count($categorias) > 0)
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Nombre</th><th>Categoría padre</th><th class="r">Productos</th><th class="r">Acciones</th></tr></thead>
                            <tbody>
                                @foreach ($categorias as $c)
                                    <tr>
                                        <td><span class="tag">{{ $c['name'] ?? '-' }}</span></td>
                                        <td class="cell-muted">{{ $c['parent']['name'] ?? '—' }}</td>
                                        <td class="r">{{ $c['products_count'] ?? '—' }}</td>
                                        <td>
                                            <div class="row-actions">
                                                <a class="icon-action" href="{{ route('products.index', ['categoria' => $c['id']]) }}" title="Ver productos" aria-label="Ver productos de {{ $c['name'] ?? '' }}"><x-icon name="package" :size="17" /></a>
                                                @if ($esAdmin)
                                                    <a class="icon-action" href="{{ route('categories.edit', $c['id']) }}" title="Editar" aria-label="Editar {{ $c['name'] ?? '' }}"><x-icon name="pencil" :size="17" /></a>
                                                    @if (($c['products_count'] ?? 1) === 0 && ($c['children_count'] ?? 1) === 0)
                                                        <form method="POST" action="{{ route('categories.destroy', $c['id']) }}"
                                                              data-confirm-titulo="¿Eliminar categoría?"
                                                              data-confirm="Se eliminará la categoría «{{ $c['name'] ?? '' }}»."
                                                              data-confirm-boton="Eliminar">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="icon-action icon-action--danger" title="Eliminar" aria-label="Eliminar {{ $c['name'] ?? '' }}"><x-icon name="trash" :size="17" /></button>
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
                @else
                    <x-estado titulo="Aún no hay categorías" mensaje="Crea la primera con el formulario." />
                @endif
            </div>
        </section>

        @if ($esAdmin)
            <section class="card" aria-labelledby="t-nueva">
                <div class="card__head">
                    <div><h2 class="card__title" id="t-nueva">Nueva categoría</h2></div>
                </div>
                <div class="card__body">
                    <form method="POST" action="{{ route('categories.store') }}" class="form">
                        @csrf
                        <x-errores-generales />
                        <x-campo nombre="name" etiqueta="Nombre" :requerido="true" maxlength="255" placeholder="Ej. Cuadernos" />
                        <x-seleccion nombre="parent_id" etiqueta="Categoría padre" :opciones="$opciones" vacio="Ninguna (categoría principal)" ayuda="Opcional: úsala para crear una subcategoría." />
                        <button type="submit" class="btn btn--primary" style="width: 100%"><x-icon name="plus" :size="18" /> Crear categoría</button>
                    </form>
                </div>
            </section>
        @endif

    </div>

@endif

@endsection
