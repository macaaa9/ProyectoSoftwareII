@extends('layouts.app')

@section('title', 'Kardex | Papiers')

@section('content')

<div class="container-fluid">

    <h2 class="mb-1">Kardex · auditoría</h2>
    <p class="text-muted mb-3">Quién, cuándo y qué movimiento se hizo sobre el inventario · ms-auditoria (bitácora inmutable)</p>

    <form method="GET" action="{{ route('reportes.auditoria') }}" class="row g-2 mb-3">
        <div class="col-md-2">
            <input type="number" min="1" name="producto" value="{{ $filtros['producto'] ?? '' }}" class="form-control" placeholder="ID producto">
        </div>
        <div class="col-md-3">
            <select name="tipo" class="form-select">
                <option value="">Todos los tipos</option>
                @foreach (['ENTRADA' => 'Entrada', 'SALIDA' => 'Salida', 'AJUSTE' => 'Ajuste', 'RECEPCION_MERCANCIA' => 'Recepción de mercancía', 'DEVOLUCION_PROVEEDOR' => 'Devolución a proveedor'] as $valor => $texto)
                    <option value="{{ $valor }}" @selected(($filtros['tipo'] ?? null) === $valor)>{{ $texto }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto">
            <button class="btn btn-dark">Filtrar</button>
            <a href="{{ route('reportes.auditoria') }}" class="btn btn-outline-secondary">Limpiar</a>
        </div>
    </form>

    @if (! empty($apiError))
        <div class="alert alert-danger">No fue posible consultar la auditoría en ms-auditoria.</div>
    @else
        <div class="card shadow-sm">
            <div class="card-body">
                <p class="text-muted">{{ $total }} registros</p>

                @if (count($filas) > 0)
                    <div class="table-responsive">
                        <table class="table table-sm table-striped">
                            <thead>
                                <tr><th>Fecha y hora (UTC)</th><th>Operación</th><th>Producto</th><th class="text-end">Cantidad anterior</th><th class="text-end">Cantidad movida</th><th>Motivo</th><th>Referencia</th><th>Origen</th><th>Usuario</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($filas as $f)
                                    <tr>
                                        <td>{{ str_replace(['T', 'Z'], [' ', ''], $f['fecha_hora'] ?? '-') }}</td>
                                        <td>{{ str_replace('_', ' ', $f['tipo_operacion'] ?? '-') }}</td>
                                        <td>{{ $f['producto_id'] ?? '-' }}</td>
                                        <td class="text-end">{{ $f['cantidad_anterior'] ?? '-' }}</td>
                                        <td class="text-end">{{ $f['cantidad_modificada'] ?? '-' }}</td>
                                        <td>{{ $f['motivo'] ?? '-' }}</td>
                                        <td>{{ $f['referencia'] ?? '-' }}</td>
                                        <td>{{ $f['servicio_origen'] ?? '-' }}</td>
                                        <td>{{ $f['usuario_id'] ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @include('reportes._paginacion')
                @else
                    <p class="text-muted mb-0">No hay registros con esos filtros.</p>
                @endif
            </div>
        </div>
    @endif

</div>

@endsection
