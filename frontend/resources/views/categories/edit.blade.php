@extends('layouts.app')

@section('title', 'Editar categoría | Papiers')
@section('seccion', 'Categorías')

@section('content')

@php
    $opciones = [];
    foreach ($categorias as $c) {
        if (! in_array((int) $c['id'], $excluidas, true)) { $opciones[$c['id']] = $c['name']; }
    }
@endphp

<a class="back" href="{{ route('categories.index') }}"><x-icon name="arrow-left" :size="16" /> Volver a categorías</a>

<x-page-header titulo="Editar categoría" :descripcion="$categoria['name'] ?? ''" />

<div class="card form-narrow">
    <div class="card__body">
        <form method="POST" action="{{ route('categories.update', $categoria['id']) }}" class="form">
            @csrf
            @method('PUT')
            <x-errores-generales />
            <x-campo nombre="name" etiqueta="Nombre" :valor="$categoria['name'] ?? ''" :requerido="true" maxlength="255" />
            <x-seleccion nombre="parent_id" etiqueta="Categoría padre" :opciones="$opciones" :valor="$categoria['parent_id'] ?? ''" vacio="Ninguna (categoría principal)" ayuda="No aparecen sus propias subcategorías." />
            <div class="form-actions">
                <a class="btn btn--ghost" href="{{ route('categories.index') }}">Cancelar</a>
                <button type="submit" class="btn btn--primary"><x-icon name="save" :size="18" /> Guardar cambios</button>
            </div>
        </form>
    </div>
</div>

@endsection
