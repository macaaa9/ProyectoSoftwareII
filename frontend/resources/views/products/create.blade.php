@extends('layouts.app')

@section('title', 'Nuevo producto | Papiers')
@section('seccion', 'Productos')

@section('content')

<a class="back" href="{{ route('products.index') }}"><x-icon name="arrow-left" :size="16" /> Volver a productos</a>

<x-page-header titulo="Nuevo producto" descripcion="Registra un producto en el catálogo y, si quieres, su stock inicial." />

<div class="card form-narrow">
    <div class="card__body">
        @include('products._form')
    </div>
</div>

@endsection
