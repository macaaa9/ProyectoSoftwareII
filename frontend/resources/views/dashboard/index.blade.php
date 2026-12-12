@extends('layouts.app')

@section('title', 'Dashboard | Papiers')
@section('seccion', 'Dashboard')

@section('content')

@php
    $primerNombre = \Illuminate\Support\Str::before(trim(session('user.name') ?? ''), ' ');
    $dinero = fn ($n) => number_format((float) $n, 0, ',', '.');
@endphp

@if ($sinConexion)

    <section class="hero">
        <div>
            <p class="hero__hello" data-saludo data-nombre="{{ $primerNombre }}">Hola{{ $primerNombre ? ', ' . $primerNombre : '' }}</p>
            <h1>Dashboard</h1>
            <p class="hero__status"><span class="dot dot--crit"></span> Sin conexión con el API Gateway.</p>
        </div>
    </section>

    <div class="card">
        <x-estado tipo="error" titulo="No fue posible conectar con el API Gateway"
                  mensaje="Verifica que los servicios estén en línea e inténtalo de nuevo." :reintentar="true" />
    </div>

@else

    @php
        $semaforo = $kpis['semaforo'] ?? ['disponible' => 0, 'stock_bajo' => 0, 'agotado' => 0];
        $disp = (int) ($semaforo['disponible'] ?? 0);
        $bajo = (int) ($semaforo['stock_bajo'] ?? 0);
        $agot = (int) ($semaforo['agotado'] ?? 0);
        $totalExist = $disp + $bajo + $agot;
        $alertas = $bajo + $agot;

        $pct = fn (int $n) => $totalExist > 0 ? $n * 100 / $totalExist : 0;
        $fmtPct = fn (float $p) => number_format($p, $p == round($p) ? 0 : 1, ',', '.');

        $quiebre = (float) ($kpis['quiebres']['porcentaje_quiebre'] ?? 0);
        $enQuiebre = (int) ($kpis['quiebres']['en_quiebre'] ?? 0);
        $nivelQuiebre = $quiebre <= 0 ? 'ok' : ($quiebre < 10 ? 'warn' : 'crit');

        $unidades = (int) ($kpis['unidades_totales'] ?? 0);
        $promedio = $totalExist > 0 ? $unidades / $totalExist : null;

        $rotacion = $kpis['rotacion']['top_mayor'] ?? [];
        $maxUnidades = max(1, ...array_map(fn ($r) => (float) ($r['unidades_salida'] ?? 0), $rotacion ?: [0]));
        $maxIndice = max(0.0001, ...array_map(fn ($r) => (float) ($r['indice_rotacion'] ?? 0), $rotacion ?: [0]));

        $a = $pct($disp);
        $b = $a + $pct($bajo);
    @endphp

    {{-- Encabezado --}}
    <section class="hero">
        <div>
            <p class="hero__hello" data-saludo data-nombre="{{ $primerNombre }}">Hola{{ $primerNombre ? ', ' . $primerNombre : '' }}</p>
            <h1>Dashboard</h1>
            @if (! $kpis)
                <p class="hero__status"><span class="dot dot--warn"></span> No fue posible obtener los indicadores desde ms-reportes.</p>
            @elseif ($agot > 0)
                <p class="hero__status"><span class="dot dot--crit"></span>
                    <span>{{ $agot }} {{ $agot === 1 ? 'existencia agotada' : 'existencias agotadas' }} y {{ $bajo }} con stock bajo requieren atención.</span></p>
            @elseif ($bajo > 0)
                <p class="hero__status"><span class="dot dot--warn"></span>
                    <span>{{ $bajo }} {{ $bajo === 1 ? 'existencia con stock bajo' : 'existencias con stock bajo' }}; el resto del inventario está disponible.</span></p>
            @else
                <p class="hero__status"><span class="dot"></span> Inventario en orden: sin existencias agotadas ni con stock bajo.</p>
            @endif
        </div>
        <div class="page-actions">
            <a class="btn btn--primary" href="{{ route('reportes.existencias') }}"><x-icon name="warehouse" :size="18" /> Ver existencias</a>
            <a class="btn btn--ghost" href="{{ route('reportes.auditoria') }}"><x-icon name="clipboard" :size="18" /> Kardex</a>
        </div>
    </section>

    @if (! $kpis)

        <div class="card">
            <x-estado tipo="error" titulo="Indicadores no disponibles"
                      mensaje="No fue posible obtener los indicadores desde ms-reportes. El catálogo se muestra más abajo." :reintentar="true" />
        </div>

    @else

        {{-- Indicadores (RF14) --}}
        <section class="kpis" aria-label="Indicadores principales">

            <article class="card kpi">
                <div class="kpi__top">
                    <span class="kpi__label">Valor total del inventario</span>
                    <span class="tile"><x-icon name="dollar" /></span>
                </div>
                <p class="kpi__value"><small>$</small>{{ $dinero($kpis['valor_total_inventario'] ?? 0) }}</p>
                <p class="kpi__foot">{{ $dinero($totalExist) }} registros de existencias</p>
            </article>

            <article class="card kpi">
                <div class="kpi__top">
                    <span class="kpi__label">Unidades en stock</span>
                    <span class="tile tile--teal"><x-icon name="layers" /></span>
                </div>
                <p class="kpi__value">{{ $dinero($unidades) }}</p>
                <p class="kpi__foot">
                    @if ($promedio !== null)
                        Promedio de {{ $dinero(round($promedio)) }} por registro
                    @else
                        Sin existencias registradas
                    @endif
                </p>
            </article>

            <article class="card kpi">
                <div class="kpi__top">
                    <span class="kpi__label">Productos activos</span>
                    <span class="tile tile--ok"><x-icon name="badge-check" /></span>
                </div>
                <p class="kpi__value">{{ $dinero($kpis['productos_activos'] ?? 0) }}</p>
                <p class="kpi__foot"><a class="link" href="{{ route('products.index') }}">Consultar catálogo <x-icon name="arrow-right" :size="14" /></a></p>
            </article>

            <article class="card kpi">
                <div class="kpi__top">
                    <span class="kpi__label">Quiebre de stock</span>
                    <span class="tile tile--{{ $nivelQuiebre === 'ok' ? 'ok' : ($nivelQuiebre === 'warn' ? 'warn' : 'crit') }}"><x-icon name="trending-down" /></span>
                </div>
                <p class="kpi__value">{{ $fmtPct($quiebre) }}<small>%</small></p>
                <div>
                    <div class="meter meter--{{ $nivelQuiebre }}" role="img" aria-label="{{ $fmtPct($quiebre) }} % de quiebre"><i style="width: {{ min(100, $quiebre) }}%"></i></div>
                    <p class="kpi__foot">{{ $enQuiebre }} {{ $enQuiebre === 1 ? 'producto sin existencias' : 'productos sin existencias' }}</p>
                </div>
            </article>

        </section>

        <div class="grid-12">

            {{-- Estado de las existencias --}}
            <section class="card card--fill col-5" aria-labelledby="t-estado">
                <div class="card__head">
                    <div>
                        <h2 class="card__title" id="t-estado">Estado de las existencias</h2>
                        <p class="card__sub">{{ $dinero($totalExist) }} registros clasificados</p>
                    </div>
                </div>
                <div class="card__body">
                    <div class="stock">
                        <div class="donut {{ $totalExist === 0 ? 'donut--empty' : '' }}" style="--a: {{ round($a, 2) }}%; --b: {{ round($b, 2) }}%;" role="img"
                             aria-label="Disponible {{ $disp }}, stock bajo {{ $bajo }}, agotado {{ $agot }}">
                            <div class="donut__hole">
                                <strong>{{ $dinero($totalExist) }}</strong>
                                <span>Registros</span>
                            </div>
                        </div>

                        <ul class="legend">
                            <li>
                                <a href="{{ route('reportes.existencias', ['estado' => 'disponible']) }}">
                                    <div class="legend__row"><span><i class="swatch"></i> Disponible</span><span><b>{{ $dinero($disp) }}</b><em>{{ $fmtPct($pct($disp)) }}%</em></span></div>
                                    <div class="meter meter--ok"><i style="width: {{ $pct($disp) }}%"></i></div>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('reportes.existencias', ['estado' => 'stock_bajo']) }}">
                                    <div class="legend__row"><span><i class="swatch swatch--warn"></i> Stock bajo</span><span><b>{{ $dinero($bajo) }}</b><em>{{ $fmtPct($pct($bajo)) }}%</em></span></div>
                                    <div class="meter meter--warn"><i style="width: {{ $pct($bajo) }}%"></i></div>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('reportes.existencias', ['estado' => 'agotado']) }}">
                                    <div class="legend__row"><span><i class="swatch swatch--crit"></i> Agotado</span><span><b>{{ $dinero($agot) }}</b><em>{{ $fmtPct($pct($agot)) }}%</em></span></div>
                                    <div class="meter meter--crit"><i style="width: {{ $pct($agot) }}%"></i></div>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </section>

            {{-- Alertas de inventario (RF09) --}}
            <section class="card col-7" aria-labelledby="t-alertas">
                <div class="card__head">
                    <div>
                        <h2 class="card__title" id="t-alertas">Alertas de inventario</h2>
                        <p class="card__sub">Ordenadas por prioridad</p>
                    </div>
                    @if ($alertas > 0)
                        <a class="link" href="{{ route('reposicion.index') }}">Ver qué reponer <x-icon name="arrow-right" :size="16" /></a>
                    @endif
                </div>
                <div class="card__body">

                    @if ($alertas === 0)
                        <ul class="alerts">
                            <li class="alert alert--ok">
                                <span class="alert__icon"><x-icon name="check-circle" /></span>
                                <div class="alert__main">
                                    <p class="alert__title">Sin alertas activas</p>
                                    <p class="alert__text">Todas las existencias están disponibles.</p>
                                </div>
                            </li>
                        </ul>
                    @else
                        <ul class="alerts">
                            @if ($agot > 0)
                                <li class="alert alert--crit">
                                    <span class="alert__icon"><x-icon name="x-circle" /></span>
                                    <div class="alert__main">
                                        <p class="alert__title"><span class="prio">Crítica</span>{{ $agot }} {{ $agot === 1 ? 'producto agotado' : 'productos agotados' }}</p>
                                        <p class="alert__text">Sin unidades disponibles para la venta.</p>
                                    </div>
                                    <a class="btn btn--sm" href="{{ route('reportes.existencias', ['estado' => 'agotado']) }}">Ver detalle</a>
                                </li>
                            @endif
                            @if ($bajo > 0)
                                <li class="alert alert--warn">
                                    <span class="alert__icon"><x-icon name="alert" /></span>
                                    <div class="alert__main">
                                        <p class="alert__title"><span class="prio">Atención</span>{{ $bajo }} {{ $bajo === 1 ? 'producto con stock bajo' : 'productos con stock bajo' }}</p>
                                        <p class="alert__text">Conviene reponerlos antes de que se agoten.</p>
                                    </div>
                                    <a class="btn btn--sm" href="{{ route('reportes.existencias', ['estado' => 'stock_bajo']) }}">Ver detalle</a>
                                </li>
                            @endif
                        </ul>

                        @if (count($agotados) > 0)
                            <p class="subhead">Agotados recientes</p>
                            <ul class="affected">
                                @foreach ($agotados as $f)
                                    <li>
                                        <a href="{{ route('reportes.existencias', ['q' => $f['codigo'] ?? '']) }}">
                                            <span class="code">{{ $f['codigo'] ?? '-' }}</span>
                                            <span class="affected__name">{{ $f['nombre'] ?? '-' }}</span>
                                            <span class="affected__qty affected__qty--crit">{{ $f['cantidad'] ?? 0 }} u.</span>
                                            <x-icon name="chevron-right" :size="16" />
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        @if (count($stockBajo) > 0)
                            <p class="subhead">Stock bajo</p>
                            <ul class="affected">
                                @foreach ($stockBajo as $f)
                                    <li>
                                        <a href="{{ route('reportes.existencias', ['q' => $f['codigo'] ?? '']) }}">
                                            <span class="code">{{ $f['codigo'] ?? '-' }}</span>
                                            <span class="affected__name">{{ $f['nombre'] ?? '-' }}</span>
                                            <span class="affected__qty affected__qty--warn">{{ $f['cantidad'] ?? 0 }} u.</span>
                                            <x-icon name="chevron-right" :size="16" />
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    @endif

                </div>
            </section>

        </div>

        {{-- Mayor rotación --}}
        <section class="card" style="margin-bottom: 16px" aria-labelledby="t-rotacion">
            <div class="card__head">
                <div>
                    <h2 class="card__title" id="t-rotacion">Mayor rotación</h2>
                    <p class="card__sub">Últimos {{ $kpis['rotacion']['periodo_dias'] ?? 30 }} días · productos con más unidades vendidas</p>
                </div>
                <span class="tile"><x-icon name="flame" /></span>
            </div>
            <div class="card__body card__body--flush">
                @if (! empty($rotacion))
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Código</th>
                                    <th>Producto</th>
                                    <th class="r">Unidades vendidas</th>
                                    <th class="r">Stock actual</th>
                                    <th class="r">Índice de rotación</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rotacion as $i => $r)
                                    @php
                                        $vendidas = (float) ($r['unidades_salida'] ?? 0);
                                        $indice = $r['indice_rotacion'] ?? null;
                                    @endphp
                                    <tr>
                                        <td><span class="rank {{ $i < 3 ? 'rank--top' : '' }}">{{ $i + 1 }}</span></td>
                                        <td><span class="code">{{ $r['codigo'] ?? '-' }}</span></td>
                                        <td class="cell-name">{{ $r['nombre'] ?? '-' }}</td>
                                        <td class="r">
                                            <div class="bar-cell">
                                                <div class="meter" aria-hidden="true"><i style="width: {{ round($vendidas * 100 / $maxUnidades) }}%"></i></div>
                                                <b>{{ $dinero($vendidas) }}</b>
                                            </div>
                                        </td>
                                        <td class="r">{{ $dinero($r['stock_actual'] ?? 0) }}</td>
                                        <td class="r"><span class="idx {{ $indice !== null && (float) $indice >= $maxIndice ? 'idx--hot' : '' }}">{{ $indice ?? '—' }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <x-estado compacto titulo="Sin movimientos de salida" mensaje="Aún no hay ventas registradas en el periodo." />
                @endif
            </div>
        </section>

    @endif

    {{-- Catálogo --}}
    <section class="card" aria-labelledby="t-catalogo">
        <div class="card__head">
            <div>
                <h2 class="card__title" id="t-catalogo">Catálogo</h2>
                <p class="card__sub">Primeros productos de ms-catalog</p>
            </div>
            @if (! is_null($totalProductos))
                <a class="link" href="{{ route('products.index') }}">{{ $dinero($totalProductos) }} productos · ver todos <x-icon name="arrow-right" :size="16" /></a>
            @endif
        </div>
        <div class="card__body card__body--flush">
            @if (is_null($productos))
                <x-estado tipo="error" compacto titulo="Catálogo no disponible"
                          mensaje="No fue posible obtener los productos desde ms-catalog." :reintentar="true" />
            @elseif (count($productos) === 0)
                <x-estado compacto titulo="El catálogo está vacío" mensaje="Todavía no hay productos en el catálogo." />
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr><th>Código</th><th>Nombre</th><th>Categoría</th><th class="r">Precio</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($productos as $p)
                                <tr>
                                    <td><span class="code">{{ $p['code'] ?? '-' }}</span></td>
                                    <td class="cell-name">{{ $p['name'] ?? '-' }}</td>
                                    <td>
                                        @if (! empty($p['category']['name']))
                                            <span class="tag">{{ $p['category']['name'] }}</span>
                                        @else
                                            <span class="cell-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="r cell-name">$ {{ $dinero($p['price'] ?? 0) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

@endif

@endsection
