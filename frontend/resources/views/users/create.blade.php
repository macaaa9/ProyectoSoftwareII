@extends('layouts.app')

@section('title', 'Nuevo usuario | Papiers')
@section('seccion', 'Usuarios')

@section('content')

<a class="back" href="{{ route('users.index') }}"><x-icon name="arrow-left" :size="16" /> Volver a usuarios</a>

<x-page-header titulo="Nuevo usuario" descripcion="Crea una cuenta para que otra persona ingrese al sistema." />

<div class="card form-narrow">
    <div class="card__body">
        @include('users._form')
    </div>
</div>

@endsection
