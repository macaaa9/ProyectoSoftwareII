@extends('layouts.app')

@section('title', $proveedor['name'] . ' | Papiers')
@section('seccion', 'Proveedores')

@section('content')
@php
    $esAdmin = session('user.role') === 'Administrator';
    $activo = (bool) ($proveedor['active'] ?? true);
    $asociar = $esAdmin && $activo && $productos !== null;
    $opciones = [];
    foreach ($disponibles as $d) {
        $opciones[$d['id']] = $d['code'] . ' · ' . $d['name'] . ($d['supplier_id'] ? ' (tiene otro proveedor)' : '');
    }
@endphp

<a class="back" href="{{ route('proveedores.index') }}"><x-icon name="arrow-left" :size="16" /> Volver a proveedores</a>

<x-page-header :titulo="$proveedor['name']" :descripcion="'NIT ' . $proveedor['tax_id'] . ($activo ? '' : ' · Proveedor inactivo')">
    <x-slot:acciones>
        @if ($esAdmin)
            <a class="btn btn--ghost" href="{{ route('proveedores.edit', $proveedor['id']) }}"><x-icon name="pencil" :size="17" /> Editar</a>
            @include('proveedores._estado', ['p' => $proveedor, 'icono' => false])
        @endif
    </x-slot:acciones>
</x-page-header>

<div class="split">

    <section class="card" aria-labelledby="t-prod">
        <div class="card__head">
            <div>
                <h2 class="card__title" id="t-prod">Productos que vende</h2>
                <p class="card__sub">Cada producto tiene un solo proveedor</p>
            </div>
        </div>
        <div class="card__body card__body--flush">
            @if ($productos === null)
                <x-estado tipo="error" titulo="No fue posible consultar los productos" mensaje="ms-catalog no respondió. Inténtalo de nuevo en unos segundos." :reintentar="true" />
            @elseif (count($productos) > 0)
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Código</th><th>Nombre</th>@if ($esAdmin)<th class="r">Acciones</th>@endif</tr></thead>
                        <tbody>
                            @foreach ($productos as $p)
                                <tr>
                                    <td><span class="code">{{ $p['code'] }}</span></td>
                                    <td><a class="row-link" href="{{ route('products.show', $p['id']) }}">{{ $p['name'] }}</a></td>
                                    @if ($esAdmin)
                                        <td>
                                            <div class="row-actions">
                                                <form method="POST" action="{{ route('proveedores.products.detach', [$proveedor['id'], $p['id']]) }}"
                                                      data-confirm-titulo="¿Quitar producto?"
                                                      data-confirm="«{{ $p['name'] }}» quedará sin proveedor. El producto no se elimina."
                                                      data-confirm-boton="Quitar">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="icon-action icon-action--danger" title="Quitar del proveedor" aria-label="Quitar {{ $p['name'] }}"><x-icon name="x" :size="17" /></button>
                                                </form>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <x-estado titulo="Sin productos asociados" :mensaje="$asociar ? 'Asocia el primero con el formulario.' : 'Aún no se le ha asociado ningún producto.'" />
            @endif
        </div>
    </section>

    <div class="stack">
        <section class="card" aria-labelledby="t-datos">
            <div class="card__head">
                <div><h2 class="card__title" id="t-datos">Contacto</h2></div>
                <span class="badge badge--{{ $activo ? 'ok' : 'neutral' }}">{{ $activo ? 'Activo' : 'Inactivo' }}</span>
            </div>
            <div class="card__body">
                <dl class="facts">
                    <div><dt>Teléfono</dt><dd>{{ ($proveedor['phone'] ?? '') ?: '—' }}</dd></div>
                    <div><dt>Correo</dt><dd style="overflow-wrap: anywhere">{{ ($proveedor['email'] ?? '') ?: '—' }}</dd></div>
                </dl>
            </div>
        </section>

        @if ($asociar)
            <section class="card" aria-labelledby="t-asociar">
                <div class="card__head"><div><h2 class="card__title" id="t-asociar">Asociar un producto</h2></div></div>
                <div class="card__body">
                    <form method="POST" action="{{ route('proveedores.products.attach', $proveedor['id']) }}" class="form">
                        @csrf
                        <x-seleccion nombre="product_id" etiqueta="Producto" :opciones="$opciones" vacio="Selecciona un producto" :requerido="true" ayuda="Si ya tiene otro proveedor, se cambia por este." />
                        <button type="submit" class="btn btn--primary" style="width: 100%"><x-icon name="plus" :size="18" /> Asociar</button>
                    </form>
                </div>
            </section>
        @endif
    </div>

</div>

@endsection
