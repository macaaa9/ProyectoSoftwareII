@extends('layouts.app')

@section('title', 'Orden OC-' . $orden['id'] . ' | Papiers')
@section('seccion', 'Órdenes de compra')

@section('content')
@php
    $esAdmin = session('user.role') === 'Administrator';
    $n = fn ($v) => number_format((float) $v, 0, ',', '.');
    $nombre = fn ($id) => $productos[$id]['name'] ?? "Producto #$id";
    $estado = $orden['status'];

    $operaciones = collect($orden['receipts'])->map(fn ($o) => $o + ['tipo' => 'Recepción', 'nivel' => 'ok', 'texto' => $o['note'] ?? null])
        ->concat(collect($orden['returns'])->map(fn ($o) => $o + ['tipo' => 'Devolución a proveedor', 'nivel' => 'crit', 'texto' => $o['reason'],
            'items' => [['product_id' => $o['product_id'], 'quantity' => $o['quantity']]]]))
        ->sortByDesc('created_at');
    $pendiente = $operaciones->contains('status', 'pending');

    $devuelto = collect($orden['returns'])->groupBy('product_id')->map->sum('quantity');
    $devolubles = collect($orden['items'])->map(fn ($i) => $i + ['disponible' => $i['received_quantity'] - ($devuelto[$i['product_id']] ?? 0)])
        ->where('disponible', '>', 0);
    $puedeRecibir = $esAdmin && ! $pendiente && in_array($estado, ['sent', 'partially_received'], true);
    $puedeDevolver = $esAdmin && ! $pendiente && $devolubles->isNotEmpty();
@endphp

<a class="back" href="{{ route('ordenes.index') }}"><x-icon name="arrow-left" :size="16" /> Volver a órdenes</a>

<x-page-header :titulo="'Orden OC-' . $orden['id']" :descripcion="($orden['supplier']['name'] ?? '-') . ' · creada el ' . substr($orden['created_at'], 0, 10)">
    <x-slot:acciones>
        @if ($esAdmin && ! $pendiente && in_array($estado, ['pending', 'sent'], true))
            <form method="POST" action="{{ route('ordenes.status', $orden['id']) }}"
                  data-confirm-titulo="¿Cancelar la orden?" data-confirm="La orden OC-{{ $orden['id'] }} quedará cancelada. Esta acción no se puede deshacer." data-confirm-boton="Cancelar orden">
                @csrf
                <input type="hidden" name="status" value="cancelled">
                <button type="submit" class="btn btn--ghost-danger"><x-icon name="x" :size="17" /> Cancelar orden</button>
            </form>
        @endif
        @if ($esAdmin && $estado === 'pending')
            <form method="POST" action="{{ route('ordenes.status', $orden['id']) }}">
                @csrf
                <input type="hidden" name="status" value="sent">
                <button type="submit" class="btn btn--primary"><x-icon name="arrow-right" :size="17" /> Marcar como enviada</button>
            </form>
        @endif
    </x-slot:acciones>
</x-page-header>

@if ($pendiente)
    <div class="notice">
        <x-icon name="alert" :size="20" />
        <span>Inventario no confirmó la última operación. Reintentar es seguro: el stock no se mueve dos veces.</span>
        @if ($esAdmin)
            <form method="POST" action="{{ route('ordenes.confirm', $orden['id']) }}" style="margin-left: auto">
                @csrf
                <button type="submit" class="btn btn--primary btn--sm"><x-icon name="refresh" :size="16" /> Reintentar</button>
            </form>
        @endif
    </div>
@endif

@unless ($puedeRecibir)
    <x-errores-generales />
@endunless

<div class="split">

    <div class="stack">
        <section class="card" aria-labelledby="t-items">
            <div class="card__head">
                <div>
                    <h2 class="card__title" id="t-items">Productos</h2>
                    <p class="card__sub">Total $ {{ $n($orden['total']) }}</p>
                </div>
                <x-estado-orden :estado="$estado" />
            </div>
            <div class="card__body card__body--flush">
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Producto</th><th class="r">Precio</th><th class="r">Pedido</th><th class="r">Recibido</th><th class="r">Falta</th><th class="r">Devuelto</th></tr></thead>
                        <tbody>
                            @foreach ($orden['items'] as $i)
                                <tr>
                                    <td><a class="row-link" href="{{ route('products.show', $i['product_id']) }}">{{ $nombre($i['product_id']) }}</a></td>
                                    <td class="r nowrap">$ {{ $n($i['unit_price']) }}</td>
                                    <td class="r">{{ $n($i['quantity']) }}</td>
                                    <td class="r cell-name">{{ $n($i['received_quantity']) }}</td>
                                    <td class="r">{{ $n($i['pending_quantity']) }}</td>
                                    <td class="r">{{ $n($devuelto[$i['product_id']] ?? 0) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <section class="card" aria-labelledby="t-ops">
            <div class="card__head"><div><h2 class="card__title" id="t-ops">Recepciones y devoluciones</h2></div></div>
            <div class="card__body">
                @if ($operaciones->isNotEmpty())
                    <ul class="mov">
                        @foreach ($operaciones as $o)
                            <li>
                                <div>
                                    <span class="badge badge--{{ $o['nivel'] }}">{{ $o['tipo'] }}</span>
                                    @if ($o['status'] === 'pending')<span class="badge badge--warn">Sin confirmar</span>@endif
                                    <small>{{ substr(str_replace('T', ' ', $o['created_at']), 0, 16) }} UTC · usuario {{ $o['user_id'] ?? '—' }}@if ($o['texto']) · {{ $o['texto'] }}@endif</small>
                                </div>
                                <b style="text-align: right">@foreach ($o['items'] as $x){{ $n($x['quantity']) }} × {{ $nombre($x['product_id']) }}@if (! $loop->last)<br>@endif @endforeach</b>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <x-estado compacto titulo="Sin operaciones" mensaje="Aún no se ha recibido mercancía de esta orden." />
                @endif
            </div>
        </section>
    </div>

    <div class="stack">
        @if ($puedeRecibir)
            <section class="card" aria-labelledby="t-recibir">
                <div class="card__head">
                    <div>
                        <h2 class="card__title" id="t-recibir">Recibir mercancía</h2>
                        <p class="card__sub">Suma al stock lo que llegó. Puede ser una parte.</p>
                    </div>
                </div>
                <div class="card__body">
                    <form method="POST" action="{{ route('ordenes.receive', $orden['id']) }}" class="form">
                        @csrf
                        <x-errores-generales />
                        @error('items')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                        @foreach (collect($orden['items'])->where('pending_quantity', '>', 0)->values() as $k => $i)
                            <div class="fgroup">
                                <label class="label" for="rec-{{ $i['product_id'] }}">{{ $nombre($i['product_id']) }}</label>
                                <input type="hidden" name="items[{{ $k }}][product_id]" value="{{ $i['product_id'] }}">
                                <input id="rec-{{ $i['product_id'] }}" type="number" min="1" max="{{ $i['pending_quantity'] }}" step="1" name="items[{{ $k }}][quantity]" value="{{ $i['pending_quantity'] }}" class="input">
                                <p class="help">Faltan {{ $n($i['pending_quantity']) }}. Déjalo vacío si no llegó.</p>
                            </div>
                        @endforeach
                        <x-campo nombre="note" etiqueta="Nota" maxlength="255" placeholder="Ej. Remisión 558" />
                        <button type="submit" class="btn btn--primary" style="width: 100%"><x-icon name="check-circle" :size="18" /> Registrar recepción</button>
                    </form>
                </div>
            </section>
        @endif

        @if ($puedeDevolver)
            @php $err = $errors->devolucion; $conError = $err->any(); @endphp
            <section class="card" aria-labelledby="t-devolver">
                <div class="card__head">
                    <div>
                        <h2 class="card__title" id="t-devolver">Devolver al proveedor</h2>
                        <p class="card__sub">Resta del stock unidades ya recibidas</p>
                    </div>
                </div>
                <div class="card__body">
                    <form method="POST" action="{{ route('ordenes.return', $orden['id']) }}" class="form">
                        @csrf
                        @if ($conError)
                            <div class="form-error" role="alert" style="margin-bottom: 16px"><x-icon name="alert" :size="18" /><span>{{ $err->first() }}</span></div>
                        @endif
                        <div class="fgroup">
                            <label class="label" for="dev-producto">Producto</label>
                            <select id="dev-producto" name="product_id" class="select" style="width: 100%" required>
                                @foreach ($devolubles as $i)
                                    <option value="{{ $i['product_id'] }}" @selected($conError && (string) old('product_id') === (string) $i['product_id'])>{{ $nombre($i['product_id']) }} (hasta {{ $n($i['disponible']) }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="fgroup">
                            <label class="label" for="dev-cantidad">Cantidad</label>
                            <input id="dev-cantidad" type="number" min="1" step="1" name="quantity" value="{{ $conError ? old('quantity') : '' }}" class="input" required>
                        </div>
                        <div class="fgroup">
                            <label class="label" for="dev-motivo">Motivo</label>
                            <input id="dev-motivo" name="reason" maxlength="255" value="{{ $conError ? old('reason') : '' }}" class="input" placeholder="Ej. Llegó defectuoso" required>
                        </div>
                        <button type="submit" class="btn btn--ghost" style="width: 100%"><x-icon name="arrow-left" :size="18" /> Registrar devolución</button>
                    </form>
                </div>
            </section>
        @endif

        @if (! $puedeRecibir && ! $puedeDevolver)
            <section class="card">
                <x-estado compacto titulo="Sin acciones disponibles" :mensaje="match (true) {
                    ! $esAdmin => 'Solo un administrador puede recibir mercancía o devolverla.',
                    $pendiente => 'Reintenta primero la operación que quedó sin confirmar.',
                    $estado === 'pending' => 'Marca la orden como enviada para poder recibir la mercancía.',
                    default => 'Esta orden ya no admite más operaciones.',
                }" />
            </section>
        @endif
    </div>

</div>

@endsection
