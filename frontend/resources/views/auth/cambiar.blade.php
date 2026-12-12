@extends('layouts.app')

@section('title', 'Cambiar contraseña | Papiers')
@section('seccion', 'Cambiar contraseña')

@section('content')

<x-page-header titulo="Cambiar contraseña" descripcion="Al cambiarla se cierran tus sesiones abiertas en otros equipos." />

<div class="card form-narrow">
    <div class="card__body">
        <form method="POST" action="{{ route('password.update') }}" class="form">
            @csrf
            @method('PUT')
            <x-errores-generales />
            <x-campo nombre="current_password" etiqueta="Contraseña actual" tipo="password" :requerido="true" autocomplete="current-password" />
            <x-campo nombre="password" etiqueta="Contraseña nueva" tipo="password" :requerido="true" minlength="8" autocomplete="new-password" ayuda="Mínimo 8 caracteres." />
            <x-campo nombre="password_confirmation" etiqueta="Confirmar contraseña nueva" tipo="password" :requerido="true" minlength="8" autocomplete="new-password" />
            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="save" :size="18" /> Cambiar contraseña</button>
            </div>
        </form>
    </div>
</div>

@endsection
