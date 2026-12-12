@extends('layouts.app')

@section('title', 'Nueva orden de compra | Papiers')
@section('seccion', 'Órdenes de compra')

@section('content')
@php
    // Tras un error de validación se conservan las líneas escritas
    $filas = array_values(old('items', $lineas)) ?: [[]];
@endphp

<a class="back" href="{{ route('ordenes.index') }}"><x-icon name="arrow-left" :size="16" /> Volver a órdenes</a>

<x-page-header titulo="Nueva orden de compra" descripcion="Queda como borrador hasta que la envíes. El stock solo cambia al recibir la mercancía." />

@if (count($proveedores) === 0)
    <div class="card">
        <x-estado titulo="Primero registra un proveedor" mensaje="Una orden siempre va dirigida a un proveedor.">
            <a href="{{ route('proveedores.index') }}" class="btn btn--primary btn--sm">Ir a Proveedores</a>
        </x-estado>
    </div>
@else
    <section class="card">
        <div class="card__body">
            <form method="POST" action="{{ route('ordenes.store') }}" class="form">
                @csrf
                <x-errores-generales />
                @error('items')<p class="field-error" role="alert">{{ $message }}</p>@enderror

                <div style="max-width: 420px">
                    <x-seleccion nombre="supplier_id" etiqueta="Proveedor" :opciones="$proveedores" vacio="Selecciona un proveedor" :requerido="true" />
                </div>

                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th style="min-width: 280px">Producto</th><th style="width: 130px">Cantidad</th><th style="width: 170px">Precio de compra (COP)</th><th style="width: 60px"><span class="sr-only">Quitar</span></th></tr></thead>
                        <tbody id="lineas">
                            @foreach ($filas as $i => $l)
                                <tr>
                                    <td>
                                        <select name="items[{{ $i }}][product_id]" class="select" style="width: 100%" aria-label="Producto">
                                            <option value="">Selecciona un producto</option>
                                            @foreach ($productos as $id => $nombre)
                                                <option value="{{ $id }}" @selected((string) ($l['product_id'] ?? '') === (string) $id)>{{ $nombre }}</option>
                                            @endforeach
                                        </select>
                                        @error("items.$i.product_id")<p class="field-error" role="alert">{{ $message }}</p>@enderror
                                    </td>
                                    <td>
                                        <input type="number" min="1" step="1" name="items[{{ $i }}][quantity]" value="{{ $l['quantity'] ?? '' }}" class="input" aria-label="Cantidad">
                                        @error("items.$i.quantity")<p class="field-error" role="alert">{{ $message }}</p>@enderror
                                    </td>
                                    <td>
                                        <input type="number" min="0" step="0.01" name="items[{{ $i }}][unit_price]" value="{{ $l['unit_price'] ?? '' }}" class="input" aria-label="Precio de compra por unidad">
                                        @error("items.$i.unit_price")<p class="field-error" role="alert">{{ $message }}</p>@enderror
                                    </td>
                                    <td><button type="button" class="icon-action" data-quitar title="Quitar" aria-label="Quitar línea"><x-icon name="trash" :size="17" /></button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <button type="button" class="btn btn--ghost btn--sm" id="agregar" style="margin-top: 12px"><x-icon name="plus" :size="16" /> Agregar producto</button>

                <div class="form-actions">
                    <a href="{{ route('ordenes.index') }}" class="btn btn--ghost">Cancelar</a>
                    <button type="submit" class="btn btn--primary"><x-icon name="save" :size="18" /> Crear orden</button>
                </div>
            </form>
        </div>
    </section>

    <script>
        (() => {
            const lineas = document.getElementById('lineas');
            let siguiente = lineas.rows.length;

            const limpiar = (fila) => {
                fila.querySelectorAll('.field-error').forEach((e) => e.remove());
                fila.querySelectorAll('select, input').forEach((c) => { c.value = ''; });
            };

            document.getElementById('agregar').addEventListener('click', () => {
                const fila = lineas.rows[0].cloneNode(true);
                limpiar(fila);
                fila.querySelectorAll('[name]').forEach((c) => { c.name = c.name.replace(/\[\d+\]/, `[${siguiente}]`); });
                siguiente += 1;
                lineas.append(fila);
                fila.querySelector('select').focus();
            });

            lineas.addEventListener('click', (e) => {
                const boton = e.target.closest('[data-quitar]');
                if (!boton) return;
                // La última línea se vacía en vez de quitarse: sirve de molde para agregar otras
                if (lineas.rows.length > 1) boton.closest('tr').remove(); else limpiar(boton.closest('tr'));
            });
        })();
    </script>
@endif

@endsection
