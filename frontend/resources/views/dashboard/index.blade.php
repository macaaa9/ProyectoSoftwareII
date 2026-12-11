@extends('layouts.app')

@section('title', 'Dashboard | Papiers')

@section('content')

<div class="container-fluid">

    <h2 class="mb-1">Dashboard</h2>
    <p class="text-muted mb-4">Indicadores del inventario · datos de ms-reportes y ms-catalog a través del API Gateway</p>

    @if ($sinConexion)
        <div class="alert alert-danger">No fue posible conectar con el API Gateway.</div>
    @else

        @if (! $kpis)
            <div class="alert alert-warning">No fue posible obtener los indicadores desde ms-reportes.</div>
        @else
            @php
                $semaforo = $kpis['semaforo'] ?? ['disponible' => 0, 'stock_bajo' => 0, 'agotado' => 0];
                $alertas = ($semaforo['stock_bajo'] ?? 0) + ($semaforo['agotado'] ?? 0);
            @endphp

            {{-- Alertas de stock (RF09) --}}
            @if ($alertas > 0)
                <div class="alert alert-warning d-flex justify-content-between align-items-center">
                    <span>
                        <strong>Alerta de stock:</strong>
                        {{ $semaforo['stock_bajo'] }} existencias con stock bajo y {{ $semaforo['agotado'] }} agotadas.
                    </span>
                    <a href="{{ route('reportes.existencias', ['estado' => 'stock_bajo']) }}" class="btn btn-sm btn-outline-dark">Ver detalle</a>
                </div>
            @endif

            {{-- Indicadores (RF14) --}}
            <div class="row g-3 mb-3">
                <div class="col-md-3">
                    <div class="card shadow-sm h-100"><div class="card-body">
                        <h6 class="text-muted">Valor total del inventario</h6>
                        <h3 class="mb-0">$ {{ number_format($kpis['valor_total_inventario'] ?? 0, 0, ',', '.') }}</h3>
                    </div></div>
                </div>
                <div class="col-md-3">
                    <div class="card shadow-sm h-100"><div class="card-body">
                        <h6 class="text-muted">Unidades en stock</h6>
                        <h3 class="mb-0">{{ number_format($kpis['unidades_totales'] ?? 0, 0, ',', '.') }}</h3>
                    </div></div>
                </div>
                <div class="col-md-3">
                    <div class="card shadow-sm h-100"><div class="card-body">
                        <h6 class="text-muted">Productos activos</h6>
                        <h3 class="mb-0">{{ $kpis['productos_activos'] ?? 0 }}</h3>
                    </div></div>
                </div>
                <div class="col-md-3">
                    <div class="card shadow-sm h-100"><div class="card-body">
                        <h6 class="text-muted">Quiebre de stock</h6>
                        <h3 class="mb-0">{{ $kpis['quiebres']['porcentaje_quiebre'] ?? 0 }} %</h3>
                        <small class="text-muted">{{ $kpis['quiebres']['en_quiebre'] ?? 0 }} productos sin existencias</small>
                    </div></div>
                </div>
            </div>

            <div class="row g-3 mb-3">
                {{-- Semaforo de existencias --}}
                <div class="col-md-4">
                    <div class="card shadow-sm h-100"><div class="card-body">
                        <h5>Estado de las existencias</h5>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between">
                                <span><span class="badge bg-success">&nbsp;</span> Disponible</span>
                                <a href="{{ route('reportes.existencias', ['estado' => 'disponible']) }}">{{ $semaforo['disponible'] }}</a>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span><span class="badge bg-warning">&nbsp;</span> Stock bajo</span>
                                <a href="{{ route('reportes.existencias', ['estado' => 'stock_bajo']) }}">{{ $semaforo['stock_bajo'] }}</a>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span><span class="badge bg-danger">&nbsp;</span> Agotado</span>
                                <a href="{{ route('reportes.existencias', ['estado' => 'agotado']) }}">{{ $semaforo['agotado'] }}</a>
                            </li>
                        </ul>
                    </div></div>
                </div>

                {{-- Rotacion --}}
                <div class="col-md-8">
                    <div class="card shadow-sm h-100"><div class="card-body">
                        <h5>Mayor rotación <small class="text-muted">(últimos {{ $kpis['rotacion']['periodo_dias'] ?? 30 }} días)</small></h5>
                        @if (! empty($kpis['rotacion']['top_mayor']))
                            <div class="table-responsive">
                                <table class="table table-sm table-striped mb-0">
                                    <thead><tr><th>Código</th><th>Producto</th><th class="text-end">Unidades vendidas</th><th class="text-end">Stock</th><th class="text-end">Índice</th></tr></thead>
                                    <tbody>
                                        @foreach ($kpis['rotacion']['top_mayor'] as $r)
                                            <tr>
                                                <td>{{ $r['codigo'] ?? '-' }}</td>
                                                <td>{{ $r['nombre'] ?? '-' }}</td>
                                                <td class="text-end">{{ $r['unidades_salida'] ?? 0 }}</td>
                                                <td class="text-end">{{ $r['stock_actual'] ?? 0 }}</td>
                                                <td class="text-end">{{ $r['indice_rotacion'] ?? '—' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="text-muted mb-0">Sin movimientos de salida en el periodo.</p>
                        @endif
                    </div></div>
                </div>
            </div>
        @endif

        {{-- Catalogo --}}
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Catálogo <small class="text-muted">(ms-catalog)</small></h5>
                    @if (! is_null($totalProductos))
                        <a href="{{ route('products.index') }}">{{ $totalProductos }} productos · ver todos</a>
                    @endif
                </div>

                @if (is_null($productos))
                    <p class="text-danger mb-0 mt-2">No fue posible obtener los productos desde ms-catalog.</p>
                @elseif (count($productos) === 0)
                    <p class="text-muted mb-0 mt-2">Todavía no hay productos en el catálogo.</p>
                @else
                    <div class="table-responsive mt-2">
                        <table class="table table-sm table-striped mb-0">
                            <thead><tr><th>Código</th><th>Nombre</th><th>Categoría</th><th class="text-end">Precio</th></tr></thead>
                            <tbody>
                                @foreach ($productos as $p)
                                    <tr>
                                        <td>{{ $p['code'] ?? '-' }}</td>
                                        <td>{{ $p['name'] ?? '-' }}</td>
                                        <td>{{ $p['category']['name'] ?? '-' }}</td>
                                        <td class="text-end">$ {{ number_format((float) ($p['price'] ?? 0), 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

    @endif

</div>

@endsection
