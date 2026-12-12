@extends('layouts.app')

@section('title', 'Usuarios | Papiers')
@section('seccion', 'Usuarios')

@section('content')

@php
    $iniciales = function ($nombre) {
        $p = preg_split('/\s+/', trim((string) $nombre)) ?: [''];
        return mb_strtoupper(mb_substr($p[0], 0, 1) . (isset($p[1]) ? mb_substr($p[1], 0, 1) : ''));
    };
@endphp

<x-page-header titulo="Usuarios" descripcion="Administra quién puede ingresar al sistema y con qué rol.">
    <x-slot:acciones>
        <a class="btn btn--primary" href="{{ route('users.create') }}"><x-icon name="user-plus" :size="18" /> Nuevo usuario</a>
    </x-slot:acciones>
</x-page-header>

@if (! empty($apiError))

    <div class="card">
        <x-estado tipo="error" titulo="No fue posible consultar los usuarios"
                  mensaje="ms-identity no respondió. Inténtalo de nuevo en unos segundos." :reintentar="true" />
    </div>

@else

    <section class="card" aria-label="Usuarios del sistema">
        <div class="card__head">
            <div><h2 class="card__title">{{ count($usuarios) }} {{ count($usuarios) === 1 ? 'usuario' : 'usuarios' }}</h2></div>
        </div>
        <div class="card__body card__body--flush">
            @if (count($usuarios) > 0)
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Usuario</th><th>Rol</th><th>Estado</th><th>Creado</th><th class="r">Acciones</th></tr></thead>
                        <tbody>
                            @foreach ($usuarios as $u)
                                @php $esYo = (int) ($u['id'] ?? 0) === $yoId; $activo = (bool) ($u['active'] ?? true); @endphp
                                <tr>
                                    <td>
                                        <div class="person">
                                            <span class="avatar" aria-hidden="true">{{ $iniciales($u['name'] ?? '') }}</span>
                                            <div>
                                                <span class="cell-name">{{ $u['name'] ?? '-' }}</span>@if ($esYo)<span class="you">Tú</span>@endif
                                                <small>{{ $u['email'] ?? '-' }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="pill-role">{{ $u['role']['name'] ?? '-' }}</span></td>
                                    <td><span class="badge badge--{{ $activo ? 'ok' : 'neutral' }}">{{ $activo ? 'Activo' : 'Inactivo' }}</span></td>
                                    <td class="cell-muted">{{ substr((string) ($u['created_at'] ?? ''), 0, 10) ?: '-' }}</td>
                                    <td>
                                        <div class="row-actions">
                                            <a class="icon-action" href="{{ route('users.edit', $u['id']) }}" title="Editar" aria-label="Editar a {{ $u['name'] ?? 'usuario' }}"><x-icon name="pencil" :size="17" /></a>
                                            @unless ($esYo)
                                                <form method="POST" action="{{ route('users.status', $u['id']) }}"
                                                      @if ($activo)
                                                          data-confirm-titulo="¿Inactivar usuario?"
                                                          data-confirm="{{ $u['name'] ?? 'El usuario' }} no podrá iniciar sesión hasta que lo actives de nuevo. Se conserva su historial."
                                                          data-confirm-boton="Inactivar"
                                                      @endif>
                                                    @csrf
                                                    <input type="hidden" name="active" value="{{ $activo ? 0 : 1 }}">
                                                    <button type="submit" class="icon-action" title="{{ $activo ? 'Inactivar' : 'Activar' }}" aria-label="{{ $activo ? 'Inactivar' : 'Activar' }} a {{ $u['name'] ?? 'usuario' }}"><x-icon name="power" :size="17" /></button>
                                                </form>
                                                <form method="POST" action="{{ route('users.destroy', $u['id']) }}"
                                                      data-confirm-titulo="¿Eliminar usuario?"
                                                      data-confirm="{{ $u['name'] ?? 'El usuario' }} ya no podrá iniciar sesión. Esta acción no se puede deshacer."
                                                      data-confirm-boton="Eliminar">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="icon-action icon-action--danger" title="Eliminar" aria-label="Eliminar a {{ $u['name'] ?? 'usuario' }}"><x-icon name="trash" :size="17" /></button>
                                                </form>
                                            @endunless
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <x-estado titulo="Aún no hay usuarios" mensaje="Crea el primer usuario." />
            @endif
        </div>
    </section>

@endif

@endsection
