@extends('layouts.app')

@section('title', 'Editar rol | Papiers')
@section('seccion', 'Roles')

@section('content')

<a class="back" href="{{ route('roles.index') }}"><x-icon name="arrow-left" :size="16" /> Volver a roles</a>

<x-page-header titulo="Editar rol" :descripcion="$rol['name']" />

<div class="card form-narrow">
    <div class="card__body">
        <form method="POST" action="{{ route('roles.update', $rol['id']) }}" class="form">
            @csrf
            @method('PUT')
            <x-errores-generales />
            @if ($rol['is_system'])
                <x-campo nombre="name" etiqueta="Nombre" :valor="$rol['name']" :sinOld="true" :requerido="true" readonly ayuda="Es un rol del sistema: sus permisos dependen del nombre, así que no se puede cambiar." />
            @else
                <x-campo nombre="name" etiqueta="Nombre" :valor="$rol['name']" :requerido="true" maxlength="255" />
            @endif
            <x-campo nombre="description" etiqueta="Descripción" :valor="$rol['description'] ?? ''" maxlength="255" />
            <div class="form-actions">
                <a class="btn btn--ghost" href="{{ route('roles.index') }}">Cancelar</a>
                <button type="submit" class="btn btn--primary"><x-icon name="save" :size="18" /> Guardar cambios</button>
            </div>
        </form>
    </div>
</div>

@endsection
