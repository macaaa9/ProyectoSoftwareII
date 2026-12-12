@extends('layouts.app')

@section('title', 'Proveedores | Papiers')
@section('seccion', 'Proveedores')

@section('content')
@php $esAdmin = session('user.role') === 'Administrator'; @endphp

<x-page-header titulo="Proveedores" descripcion="A quién le compras. Necesitas al menos uno para crear una orden de compra." />

@if (! empty($apiError))
    <div class="card">
        <x-estado tipo="error" titulo="No fue posible consultar los proveedores"
                  mensaje="ms-purchase no respondió. Inténtalo de nuevo en unos segundos." :reintentar="true" />
    </div>
@else
    <div class="{{ $esAdmin ? 'split' : '' }}" @if ($esAdmin) style="grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr)" @endif>

        <section class="card" aria-labelledby="t-prov">
            <div class="card__head">
                <div><h2 class="card__title" id="t-prov">{{ $total }} {{ $total === 1 ? 'proveedor activo' : 'proveedores activos' }}</h2></div>
            </div>
            <div class="card__body card__body--flush">
                @if (count($proveedores) > 0)
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Nombre</th><th>NIT</th><th>Teléfono</th><th>Correo</th></tr></thead>
                            <tbody>
                                @foreach ($proveedores as $p)
                                    <tr>
                                        <td class="cell-name">{{ $p['name'] }}</td>
                                        <td><span class="code">{{ $p['tax_id'] }}</span></td>
                                        <td>{{ $p['phone'] ?? '—' }}</td>
                                        <td>{{ $p['email'] ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($paginas > 1)
                        <div class="table-foot"><span>Página {{ $pagina }} de {{ $paginas }}</span><x-pager :pagina="$pagina" :paginas="$paginas" param="page" /></div>
                    @endif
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
                        <x-campo nombre="name" etiqueta="Nombre" :requerido="true" maxlength="255" placeholder="Ej. Distribuidora Escolar" />
                        <x-campo nombre="tax_id" etiqueta="NIT" :requerido="true" maxlength="30" placeholder="Ej. 900123456-7" ayuda="Único por proveedor. No se puede repetir." />
                        <x-campo nombre="phone" etiqueta="Teléfono" maxlength="30" />
                        <x-campo nombre="email" etiqueta="Correo" tipo="email" maxlength="255" />
                        <button type="submit" class="btn btn--primary" style="width: 100%"><x-icon name="plus" :size="18" /> Crear proveedor</button>
                    </form>
                </div>
            </section>
        @endif

    </div>
@endif

@endsection
