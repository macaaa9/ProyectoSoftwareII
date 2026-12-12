@extends('layouts.app')

@section('title', ($producto['name'] ?? 'Producto') . ' | Papiers')
@section('seccion', 'Productos')

@section('content')

@php
    $esAdmin = session('user.role') === 'Administrator';
    $activo = (bool) ($producto['active'] ?? true);
    $dinero = fn ($n) => number_format((float) $n, 0, ',', '.');

    $cantidad = (int) ($inventario['quantity'] ?? 0);
    $minimo = (int) ($inventario['minimum_stock'] ?? 0);
    $maximo = $inventario['maximum_stock'] ?? null;
    $sugerido = $inventario['suggested_quantity'] ?? null;
    $estadoStock = $inventario['status'] ?? null;
    $nivel = ['agotado' => 'crit', 'stock_bajo' => 'warn', 'disponible' => 'ok'][$estadoStock] ?? 'ok';
    $tiposMov = ['entry' => 'Entrada', 'exit' => 'Salida', 'adjustment' => 'Ajuste',
        'purchase_receipt' => 'Recepción de compra', 'customer_return' => 'Devolución de cliente', 'supplier_return' => 'Devolución a proveedor'];
    $tiposMov['transfer'] = 'Traslado';
    $reparto = $inventario['warehouses'] ?? [];
    $principal = array_key_first($bodegas);
    $nivelMov = ['transfer' => 'info', 'entry' => 'ok', 'exit' => 'info', 'adjustment' => 'warn', 'purchase_receipt' => 'ok', 'customer_return' => 'ok', 'supplier_return' => 'crit'];
@endphp

<a class="back" href="{{ route('products.index') }}"><x-icon name="arrow-left" :size="16" /> Volver a productos</a>

<x-page-header :titulo="$producto['name'] ?? 'Producto'" :descripcion="'Código ' . ($producto['code'] ?? '-') . ($activo ? '' : ' · Producto inactivo')">
    <x-slot:acciones>
        @if ($esAdmin)
            <a class="btn btn--ghost" href="{{ route('products.edit', $producto['id']) }}"><x-icon name="pencil" :size="17" /> Editar</a>
            @if ($activo)
                <form method="POST" action="{{ route('products.destroy', $producto['id']) }}"
                      data-confirm-titulo="¿Desactivar producto?"
                      data-confirm="«{{ $producto['name'] ?? 'El producto' }}» dejará de aparecer en el catálogo activo. Podrás reactivarlo después."
                      data-confirm-boton="Desactivar">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn--ghost-danger"><x-icon name="power" :size="17" /> Desactivar</button>
                </form>
            @else
                <form method="POST" action="{{ route('products.activate', $producto['id']) }}">
                    @csrf
                    <button type="submit" class="btn btn--primary"><x-icon name="power" :size="17" /> Reactivar</button>
                </form>
            @endif
        @endif
    </x-slot:acciones>
</x-page-header>

<div class="split">

    {{-- Columna principal --}}
    <div class="stack">

        <section class="card" aria-labelledby="t-datos">
            <div class="card__head">
                <div><h2 class="card__title" id="t-datos">Datos del producto</h2></div>
                <span class="badge badge--{{ $activo ? 'ok' : 'neutral' }}">{{ $activo ? 'Activo' : 'Inactivo' }}</span>
            </div>
            <div class="card__body">
                <dl class="facts">
                    <div><dt>Código</dt><dd><span class="code">{{ $producto['code'] ?? '-' }}</span></dd></div>
                    <div><dt>Categoría</dt><dd>@if (! empty($producto['category']['name']))<span class="tag">{{ $producto['category']['name'] }}</span>@else - @endif</dd></div>
                    <div><dt>Proveedor</dt><dd>@if (! empty($producto['supplier_id']))<a class="link" href="{{ route('proveedores.show', $producto['supplier_id']) }}">{{ $proveedor ?? 'Ver proveedor' }}</a>@else Sin proveedor @endif</dd></div>
                    <div><dt>Precio de venta</dt><dd>$ {{ $dinero($producto['price'] ?? 0) }}</dd></div>
                    <div><dt>Unidad</dt><dd>{{ $producto['unit'] ?? '-' }}</dd></div>
                    <div class="span-2"><dt>Descripción</dt><dd style="font-weight: 450">{{ ($producto['description'] ?? '') ?: 'Sin descripción.' }}</dd></div>
                </dl>
            </div>
        </section>

        <section class="card" aria-labelledby="t-mov">
            <div class="card__head">
                <div>
                    <h2 class="card__title" id="t-mov">Últimos movimientos</h2>
                    <p class="card__sub">Entradas, salidas, ajustes y devoluciones de este producto</p>
                </div>
                <a class="link" href="{{ route('reportes.auditoria', ['producto' => $producto['id']]) }}">Ver en el Kardex <x-icon name="arrow-right" :size="16" /></a>
            </div>
            <div class="card__body">
                @if (count($movimientos) > 0)
                    <ul class="mov">
                        @foreach ($movimientos as $m)
                            @php $tipo = $m['concept'] ?? $m['type'] ?? ''; @endphp
                            <li>
                                <div>
                                    <span class="badge badge--{{ $nivelMov[$tipo] ?? 'neutral' }}">{{ $tiposMov[$tipo] ?? $tipo }}</span>
                                    <small>{{ substr(str_replace('T', ' ', $m['created_at'] ?? ''), 0, 16) }}@if ($tipo === 'transfer') · {{ $bodegas[$m['warehouse_id']] ?? '?' }} → {{ $bodegas[$m['destination_warehouse_id']] ?? '?' }}@elseif (count($bodegas) > 1 && isset($bodegas[$m['warehouse_id'] ?? 0])) · {{ $bodegas[$m['warehouse_id']] }}@endif @if (! empty($m['description'])) · {{ $m['description'] }}@endif @if (! empty($m['reference'])) · {{ $m['reference'] }}@endif</small>
                                </div>
                                @if ($tipo === 'transfer')
                                    <b>{{ $m['quantity'] }} und.</b>
                                @else
                                    <b>{{ $m['previous_stock'] ?? '-' }} → {{ $m['new_stock'] ?? '-' }}</b>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @else
                    <x-estado compacto titulo="Sin movimientos" mensaje="Aún no se han registrado entradas, salidas ni ajustes." />
                @endif
            </div>
        </section>

    </div>

    {{-- Columna lateral: inventario --}}
    <div class="stack">

        @if ($inventario)

            <section class="card" aria-labelledby="t-stock">
                <div class="card__head">
                    <div>
                        <h2 class="card__title" id="t-stock">Inventario</h2>
                        <p class="card__sub">Saldo actual de ms-inventory</p>
                    </div>
                    <x-semaforo :estado="$estadoStock" />
                </div>
                <div class="card__body">
                    <div class="stockbox stockbox--{{ $nivel }}">
                        <strong>{{ $dinero($cantidad) }}</strong>
                        <span>unidades · mínimo {{ $dinero($minimo) }}@if ($maximo !== null) · máximo {{ $dinero($maximo) }}@endif @if (! empty($inventario['location'])) · {{ $inventario['location'] }}@endif</span>
                    </div>

                    @if (count($reparto) > 1)
                        <dl class="facts" style="margin: 16px 0">
                            @foreach ($reparto as $s)
                                <div><dt>{{ $s['name'] }}</dt><dd>{{ $dinero($s['quantity']) }}</dd></div>
                            @endforeach
                        </dl>
                    @endif

                    @if ($sugerido !== null)
                        <div class="notice">
                            <x-icon name="refresh" :size="20" />
                            <span>Reposición sugerida: <b>{{ $dinero($sugerido) }}</b> unidades ({{ $dinero($maximo) }} − {{ $dinero($cantidad) }}).</span>
                        </div>
                    @elseif (in_array($estadoStock, ['stock_bajo', 'agotado'], true))
                        <div class="notice">
                            <x-icon name="alert" :size="20" />
                            <span>Requiere reposición, pero falta definir el stock máximo para sugerir la cantidad.</span>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('products.stock', $producto['id']) }}" class="form">
                        @csrf
                        <x-errores-generales />
                        <x-seleccion nombre="type" etiqueta="Tipo de movimiento" :opciones="['entry' => 'Entrada (suma unidades)', 'exit' => 'Salida (resta unidades)', 'customer_return' => 'Devolución de cliente (suma unidades)', 'adjustment' => 'Ajuste (fija el stock final)']" valor="entry" :requerido="true" />
                        @if (count($bodegasActivas) > 1)
                            <x-seleccion nombre="warehouse_id" etiqueta="Bodega" :opciones="$bodegasActivas" :valor="$principal" :requerido="true" />
                        @endif
                        <x-campo nombre="quantity" etiqueta="Cantidad" tipo="number" min="0" step="1" :requerido="true" placeholder="Ej. 20" ayuda="En un ajuste, la cantidad es el stock final que debe quedar en la bodega; puede ser 0." />
                        <x-campo nombre="description" etiqueta="Motivo" maxlength="255" placeholder="Ej. Compra a proveedor, conteo físico…" ayuda="Obligatorio en una devolución." />
                        <x-campo nombre="reference" etiqueta="Referencia" maxlength="100" placeholder="Ej. Factura 1024" ayuda="Opcional: número de factura o documento." />
                        <button type="submit" class="btn btn--primary" style="width: 100%"><x-icon name="arrow-up-down" :size="18" /> Registrar movimiento</button>
                    </form>
                </div>
            </section>

            @if (count($bodegasActivas) > 1)
                <section class="card" aria-labelledby="t-traslado">
                    <div class="card__head">
                        <div>
                            <h2 class="card__title" id="t-traslado">Trasladar entre bodegas</h2>
                            <p class="card__sub">El total del producto no cambia</p>
                        </div>
                    </div>
                    <div class="card__body">
                        <form method="POST" action="{{ route('products.transfer', $producto['id']) }}" class="form">
                            @csrf
                            <x-seleccion nombre="origen" etiqueta="Desde" :opciones="$bodegasActivas" :valor="$principal" :requerido="true" />
                            <x-seleccion nombre="destino" etiqueta="Hacia" :opciones="$bodegasActivas" vacio="Selecciona una bodega" :requerido="true" />
                            <x-campo nombre="unidades" etiqueta="Unidades" tipo="number" min="1" step="1" :requerido="true" placeholder="Ej. 20" />
                            <x-campo nombre="motivo_traslado" etiqueta="Motivo" maxlength="255" placeholder="Ej. Surtir el punto de venta" />
                            <button type="submit" class="btn btn--primary" style="width: 100%"><x-icon name="arrow-right" :size="18" /> Trasladar</button>
                        </form>
                    </div>
                </section>
            @endif

            @if ($esAdmin)
                <section class="card" aria-labelledby="t-param">
                    <div class="card__head">
                        <div>
                            <h2 class="card__title" id="t-param">Parámetros de inventario</h2>
                            <p class="card__sub">Definen el estado del stock y cuánto reponer</p>
                        </div>
                    </div>
                    <div class="card__body">
                        <form method="POST" action="{{ route('products.inventory.update', $producto['id']) }}" class="form">
                            @csrf
                            @method('PUT')
                            <x-campo nombre="minimum_stock" etiqueta="Stock mínimo" tipo="number" min="0" step="1" :valor="$minimo" :requerido="true" />
                            <x-campo nombre="maximum_stock" etiqueta="Stock máximo" tipo="number" min="1" step="1" :valor="$maximo" placeholder="Ej. 100" ayuda="Debe ser mayor que el mínimo. Se usa para sugerir cuánto reponer." />
                            <x-campo nombre="location" etiqueta="Ubicación en bodega" maxlength="255" :valor="$inventario['location'] ?? ''" placeholder="Ej. Estante A-3" />
                            <button type="submit" class="btn btn--ghost" style="width: 100%"><x-icon name="save" :size="17" /> Guardar parámetros</button>
                        </form>
                    </div>
                </section>
            @endif

        @elseif ($esAdmin)

            <section class="card" aria-labelledby="t-alta">
                <div class="card__head">
                    <div>
                        <h2 class="card__title" id="t-alta">Registrar en inventario</h2>
                        <p class="card__sub">Este producto aún no tiene saldo de inventario</p>
                    </div>
                </div>
                <div class="card__body">
                    <form method="POST" action="{{ route('products.inventory.store', $producto['id']) }}" class="form">
                        @csrf
                        <x-errores-generales />
                        <x-campo nombre="quantity" etiqueta="Stock inicial" tipo="number" min="0" step="1" :requerido="true" placeholder="Ej. 50" />
                        <x-campo nombre="minimum_stock" etiqueta="Stock mínimo" tipo="number" min="0" step="1" placeholder="Ej. 10" ayuda="En este valor o por debajo se marca como stock bajo." />
                        <x-campo nombre="maximum_stock" etiqueta="Stock máximo" tipo="number" min="1" step="1" placeholder="Ej. 100" ayuda="Debe ser mayor que el mínimo. Se usa para sugerir cuánto reponer." />
                        <x-campo nombre="location" etiqueta="Ubicación en bodega" maxlength="255" placeholder="Ej. Estante A-3" />
                        <button type="submit" class="btn btn--primary" style="width: 100%"><x-icon name="plus" :size="18" /> Registrar en inventario</button>
                    </form>
                </div>
            </section>

        @else
            <section class="card">
                <x-estado compacto titulo="Sin saldo de inventario" mensaje="Un administrador debe registrar este producto en inventario antes de mover stock." />
            </section>
        @endif

    </div>

</div>

@endsection
