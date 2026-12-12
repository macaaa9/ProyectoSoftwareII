@extends('layouts.app')

@section('title', 'Editar producto | Papiers')
@section('seccion', 'Productos')

@section('content')

<a class="back" href="{{ route('products.show', $producto['id']) }}"><x-icon name="arrow-left" :size="16" /> Volver a la ficha</a>

<x-page-header titulo="Editar producto" :descripcion="($producto['code'] ?? '') . ' · ' . ($producto['name'] ?? '')" />

<div class="card form-narrow">
    <div class="card__body">
        @include('products._form')
    </div>
</div>

@endsection
