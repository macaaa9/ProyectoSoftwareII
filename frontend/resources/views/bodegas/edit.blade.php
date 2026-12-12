@extends('layouts.app')

@section('title', 'Editar bodega | Papiers')
@section('seccion', 'Bodegas')

@section('content')

<a class="back" href="{{ route('bodegas.show', $bodega['id']) }}"><x-icon name="arrow-left" :size="16" /> Volver a la bodega</a>

<x-page-header titulo="Editar bodega" :descripcion="$bodega['name']" />

<div class="card form-narrow">
    <div class="card__body">
        <form method="POST" action="{{ route('bodegas.update', $bodega['id']) }}" class="form">
            @csrf
            @method('PUT')
            <x-errores-generales />
            @include('bodegas._campos')
            <div class="form-actions">
                <a class="btn btn--ghost" href="{{ route('bodegas.show', $bodega['id']) }}">Cancelar</a>
                <button type="submit" class="btn btn--primary"><x-icon name="save" :size="18" /> Guardar cambios</button>
            </div>
        </form>
    </div>
</div>

@endsection
