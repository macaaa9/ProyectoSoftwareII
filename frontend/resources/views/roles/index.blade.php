@extends('layouts.app')

@section('title', 'Roles | Papiers')
@section('seccion', 'Roles')

@section('content')

<x-page-header titulo="Roles" descripcion="Solo Administrator puede administrar el sistema. Cualquier otro rol consulta y registra movimientos de stock, igual que Seller." />

@if (! empty($apiError))
    <div class="card">
        <x-estado tipo="error" titulo="No fue posible consultar los roles"
                  mensaje="ms-identity no respondió. Inténtalo de nuevo en unos segundos." :reintentar="true" />
    </div>
@else
    <div class="split" style="grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr)">

        <section class="card" aria-labelledby="t-roles">
            <div class="card__head">
                <div><h2 class="card__title" id="t-roles">{{ count($roles) }} {{ count($roles) === 1 ? 'rol' : 'roles' }}</h2></div>
            </div>
            <div class="card__body card__body--flush">
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Nombre</th><th>Descripción</th><th class="r">Usuarios</th><th class="r">Acciones</th></tr></thead>
                        <tbody>
                            @foreach ($roles as $r)
                                <tr>
                                    <td><span class="pill-role">{{ $r['name'] }}</span></td>
                                    <td class="cell-muted">{{ $r['description'] ?? '—' }}</td>
                                    <td class="r">{{ $r['users_count'] ?? 0 }}</td>
                                    <td>
                                        <div class="row-actions">
                                            <a class="icon-action" href="{{ route('roles.edit', $r['id']) }}" title="Editar" aria-label="Editar {{ $r['name'] }}"><x-icon name="pencil" :size="17" /></a>
                                            @if (empty($r['is_system']) && empty($r['users_count']))
                                                <form method="POST" action="{{ route('roles.destroy', $r['id']) }}"
                                                      data-confirm-titulo="¿Eliminar rol?"
                                                      data-confirm="Se eliminará el rol «{{ $r['name'] }}»."
                                                      data-confirm-boton="Eliminar">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="icon-action icon-action--danger" title="Eliminar" aria-label="Eliminar {{ $r['name'] }}"><x-icon name="trash" :size="17" /></button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <section class="card" aria-labelledby="t-nuevo">
            <div class="card__head"><div><h2 class="card__title" id="t-nuevo">Nuevo rol</h2></div></div>
            <div class="card__body">
                <form method="POST" action="{{ route('roles.store') }}" class="form">
                    @csrf
                    <x-errores-generales />
                    <x-campo nombre="name" etiqueta="Nombre" :requerido="true" maxlength="255" placeholder="Ej. Bodeguero" />
                    <x-campo nombre="description" etiqueta="Descripción" maxlength="255" placeholder="Ej. Recibe y despacha mercancía" />
                    <button type="submit" class="btn btn--primary" style="width: 100%"><x-icon name="plus" :size="18" /> Crear rol</button>
                </form>
            </div>
        </section>

    </div>
@endif

@endsection
