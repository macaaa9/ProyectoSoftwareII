@extends('layouts.app')

@section('title', 'Proveedores | Papiers')
@section('seccion', 'Proveedores')

@section('content')
@php $esAdmin = session('user.role') === 'Administrator'; @endphp

<x-page-header titulo="Proveedores" descripcion="A quién le compras. Necesitas al menos uno para crear una orden de compra." />

<form method="GET" action="{{ route('proveedores.index') }}" class="card toolbar" role="search">
    <div class="segmented" role="group" aria-label="Estado del proveedor">
        <a href="{{ route('proveedores.index', array_filter(['q' => $q])) }}" class="{{ ! $inactivos ? 'is-on' : '' }}">Activos</a>
        <a href="{{ route('proveedores.index', array_filter(['q' => $q, 'estado' => 'inactivos'])) }}" class="{{ $inactivos ? 'is-on' : '' }}">Inactivos</a>
    </div>
    @if ($inactivos)
        <input type="hidden" name="estado" value="inactivos">
    @endif
    <label class="field">
        <span class="sr-only">Buscar proveedores</span>
        <x-icon name="search" :size="18" />
        <input type="search" name="q" value="{{ $q }}" class="input" placeholder="Buscar por nombre o NIT">
    </label>
    <div class="toolbar__end">
        @if ($q !== '' || $inactivos)
            <a href="{{ route('proveedores.index') }}" class="btn btn--ghost">Limpiar</a>
        @endif
        <button type="submit" class="btn btn--primary">Buscar</button>
    </div>
</form>

@if (! empty($apiError))
    <div class="card">
        <x-estado tipo="error" titulo="No fue posible consultar los proveedores"
                  mensaje="ms-purchase no respondió. Inténtalo de nuevo en unos segundos." :reintentar="true" />
    </div>
@else
    <div class="{{ $esAdmin ? 'split' : '' }}" @if ($esAdmin) style="grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr)" @endif>

        <section class="card" aria-labelledby="t-prov">
            <div class="card__head">
                <div><h2 class="card__title" id="t-prov">{{ $total }} {{ $total === 1 ? 'proveedor' : 'proveedores' }} {{ $inactivos ? ($total === 1 ? 'inactivo' : 'inactivos') : ($total === 1 ? 'activo' : 'activos') }}</h2></div>
            </div>
            <div class="card__body card__body--flush">
                @if (count($proveedores) > 0)
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Nombre</th><th>NIT</th><th>Teléfono</th><th>Correo</th><th class="r">Acciones</th></tr></thead>
                            <tbody>
                                @foreach ($proveedores as $p)
                                    <tr>
                                        <td><a class="row-link" href="{{ route('proveedores.show', $p['id']) }}">{{ $p['name'] }}</a></td>
                                        <td><span class="code">{{ $p['tax_id'] }}</span></td>
                                        <td>{{ $p['phone'] ?? '—' }}</td>
                                        <td>{{ $p['email'] ?? '—' }}</td>
                                        <td>
                                            <div class="row-actions">
                                                <a class="icon-action" href="{{ route('proveedores.show', $p['id']) }}" title="Ver ficha y productos" aria-label="Ver ficha de {{ $p['name'] }}"><x-icon name="eye" :size="17" /></a>
                                                @if ($esAdmin)
                                                    <a class="icon-action" href="{{ route('proveedores.edit', $p['id']) }}" title="Editar" aria-label="Editar {{ $p['name'] }}"><x-icon name="pencil" :size="17" /></a>
                                                    @include('proveedores._estado', ['icono' => true])
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($paginas > 1)
                        <div class="table-foot"><span>Página {{ $pagina }} de {{ $paginas }}</span><x-pager :pagina="$pagina" :paginas="$paginas" param="page" /></div>
                    @endif
                @elseif ($q !== '' || $inactivos)
                    <x-estado titulo="No se encontraron proveedores" mensaje="Prueba con otra búsqueda o quita los filtros." />
                @else
                    <x-estado titulo="Aún no hay proveedores" :mensaje="$esAdmin ? 'Crea el primero con el formulario.' : 'Un administrador debe registrarlos.'" />
                @endif
            </div>
        </section>

        @if ($esAdmin)
            <section class="card" aria-labelledby="t-nuevo">
                <div class="card__head"><div><h2 class="card__title" id="t-nuevo">Nuevo proveedor</h2></div></div>
                <div class="card__body">
                    <form method="POST" action="{{ route('proveedores.store') }}" class="form">
                        @csrf
                        <x-errores-generales />
                        @include('proveedores._campos', ['proveedor' => null])
                        <button type="submit" class="btn btn--primary" style="width: 100%"><x-icon name="plus" :size="18" /> Crear proveedor</button>
                    </form>
                </div>
            </section>
        @endif

    </div>
@endif

@endsection
