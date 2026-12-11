@extends('layouts.app')

@section('title', 'Existencias | Papiers')

@section('content')

<div class="container-fluid">

    <h2 class="mb-1">Existencias</h2>
    <p class="text-muted mb-3">Stock por producto y bodega · ms-reportes (se actualiza con los eventos de RabbitMQ)</p>

    <form method="GET" action="{{ route('reportes.existencias') }}" class="row g-2 mb-3">
        <div class="col-md-4">
            <input type="text" name="q" value="{{ $filtros['q'] ?? '' }}" class="form-control" placeholder="Buscar por nombre o código">
        </div>
        <div class="col-md-3">
            <select name="estado" class="form-select">
                <option value="">Todos los estados</option>
                @foreach (['disponible' => 'Disponible', 'stock_bajo' => 'Stock bajo', 'agotado' => 'Agotado'] as $valor => $texto)
                    <option value="{{ $valor }}" @selected(($filtros['estado'] ?? null) === $valor)>{{ $texto }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto">
            <button class="btn btn-dark">Filtrar</button>
            <a href="{{ route('reportes.existencias') }}" class="btn btn-outline-secondary">Limpiar</a>
        </div>
    </form>

    @if (! empty($apiError))
        <div class="alert alert-danger">No fue posible consultar las existencias en ms-reportes.</div>
    @else
        <div class="card shadow-sm">
            <div class="card-body">
                <p class="text-muted">
                    {{ $total }} registros · {{ number_format($resumen['unidades_totales'] ?? 0, 0, ',', '.') }} unidades
                </p>

                @if (count($filas) > 0)
                    <div class="table-responsive">
                        <table class="table table-sm table-striped">
                            <thead>
                                <tr><th>Código</th><th>Producto</th><th>Bodega</th><th class="text-end">Cantidad</th><th>Estado</th><th class="text-end">Precio</th><th class="text-end">Valor</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($filas as $f)
                                    @php
                                        $color = ['disponible' => 'success', 'stock_bajo' => 'warning', 'agotado' => 'danger'][$f['estado'] ?? ''] ?? 'secondary';
                                    @endphp
                                    <tr>
                                        <td>{{ $f['codigo'] ?? '-' }}</td>
                                        <td>{{ $f['nombre'] ?? '-' }}</td>
                                        <td>{{ $f['bodega_id'] ?? '-' }}</td>
                                        <td class="text-end">{{ $f['cantidad'] ?? 0 }}</td>
                                        <td><span class="badge bg-{{ $color }}">{{ str_replace('_', ' ', $f['estado'] ?? '-') }}</span></td>
                                        <td class="text-end">$ {{ number_format((float) ($f['precio'] ?? 0), 0, ',', '.') }}</td>
                                        <td class="text-end">$ {{ number_format((float) ($f['valor'] ?? 0), 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @include('reportes._paginacion')
                @else
                    <p class="text-muted mb-0">No hay existencias con esos filtros.</p>
                @endif
            </div>
        </div>
    @endif

</div>

@endsection
