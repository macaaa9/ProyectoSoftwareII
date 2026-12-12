@extends('layouts.app')

@section('title', 'Editar proveedor | Papiers')
@section('seccion', 'Proveedores')

@section('content')

<a class="back" href="{{ route('proveedores.show', $proveedor['id']) }}"><x-icon name="arrow-left" :size="16" /> Volver al proveedor</a>

<x-page-header titulo="Editar proveedor" :descripcion="$proveedor['name']" />

<div class="card form-narrow">
    <div class="card__body">
        <form method="POST" action="{{ route('proveedores.update', $proveedor['id']) }}" class="form">
            @csrf
            @method('PUT')
            <x-errores-generales />
            @include('proveedores._campos')
            <div class="form-actions">
                <a class="btn btn--ghost" href="{{ route('proveedores.show', $proveedor['id']) }}">Cancelar</a>
                <button type="submit" class="btn btn--primary"><x-icon name="save" :size="18" /> Guardar cambios</button>
            </div>
        </form>
    </div>
</div>

@endsection
