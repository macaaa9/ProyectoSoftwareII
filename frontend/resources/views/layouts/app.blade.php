@php
    $nombre = session('user.name') ?? 'Usuario';
    $rol = session('user.role');
    $partes = preg_split('/\s+/', trim($nombre)) ?: [$nombre];
    $iniciales = mb_strtoupper(mb_substr($partes[0], 0, 1) . (isset($partes[1]) ? mb_substr($partes[1], 0, 1) : mb_substr($partes[0], 1, 1)));

    $esAdmin = $rol === 'Administrator';

    $menu = [
        'Menú principal' => [
            ['ruta' => 'dashboard', 'activo' => 'dashboard', 'texto' => 'Dashboard', 'icono' => 'dashboard'],
        ],
        'Catálogo' => [
            ['ruta' => 'products.index', 'activo' => 'products.*', 'texto' => 'Productos', 'icono' => 'package'],
            ['ruta' => 'categories.index', 'activo' => 'categories.*', 'texto' => 'Categorías', 'icono' => 'tag'],
        ],
        'Inventario' => [
            ['ruta' => 'reportes.existencias', 'activo' => 'reportes.existencias', 'texto' => 'Existencias', 'icono' => 'package'],
            ['ruta' => 'bodegas.index', 'activo' => 'bodegas.*', 'texto' => 'Bodegas', 'icono' => 'warehouse'],
            ['ruta' => 'reposicion.index', 'activo' => 'reposicion.*', 'texto' => 'Reposición', 'icono' => 'refresh'],
            ['ruta' => 'reportes.auditoria', 'activo' => 'reportes.auditoria', 'texto' => 'Kardex (auditoría)', 'icono' => 'clipboard'],
        ],
        'Compras' => [
            ['ruta' => 'ordenes.index', 'activo' => 'ordenes.*', 'texto' => 'Órdenes de compra', 'icono' => 'inbox'],
            ['ruta' => 'proveedores.index', 'activo' => 'proveedores.*', 'texto' => 'Proveedores', 'icono' => 'users'],
        ],
    ];

    if ($esAdmin) {
        $menu['Administración'] = [
            ['ruta' => 'users.index', 'activo' => 'users.*', 'texto' => 'Usuarios', 'icono' => 'users'],
            ['ruta' => 'roles.index', 'activo' => 'roles.*', 'texto' => 'Roles', 'icono' => 'shield'],
        ];
    }
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b1b2b">

    <title>@yield('title', 'Papiers')</title>

    {{-- Recupera el estado del menú antes de pintar para evitar parpadeos --}}
    <script>try { if (localStorage.getItem('papiers.sidebar') === 'collapsed') document.documentElement.dataset.sb = 'collapsed'; } catch (e) {}</script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>

<div class="topprogress" id="topprogress" aria-hidden="true"></div>

<div class="shell">

    <aside class="sidebar" id="sidebar" aria-label="Navegación principal">
        <a class="sb-brand" href="{{ route('dashboard') }}" aria-label="Papiers, ir al dashboard">
            <x-logo />
            <span class="sb-wordmark">Papiers<small>Papelería</small></span>
        </a>

        <nav class="sb-nav">
            @foreach ($menu as $grupo => $items)
                <p class="sb-label">{{ $grupo }}</p>
                @foreach ($items as $item)
                    @php $activo = request()->routeIs($item['activo']); @endphp
                    <a href="{{ route($item['ruta']) }}"
                       class="sb-link {{ $activo ? 'is-active' : '' }}"
                       data-tip="{{ $item['texto'] }}"
                       @if ($activo) aria-current="page" @endif>
                        <x-icon :name="$item['icono']" />
                        <span class="sb-text">{{ $item['texto'] }}</span>
                    </a>
                @endforeach
            @endforeach
        </nav>

        <div class="sb-user">
            <span class="avatar" aria-hidden="true">{{ $iniciales }}</span>
            <div>
                <p class="sb-user__name">{{ $nombre }}</p>
                @if ($rol)
                    <p class="sb-user__role">{{ $rol }}</p>
                @endif
            </div>
        </div>
    </aside>

    <div class="sb-scrim" aria-hidden="true"></div>

    <div class="main">

        <header class="topbar">
            <button type="button" class="icon-btn" data-sb-toggle aria-controls="sidebar" aria-expanded="true" aria-label="Mostrar u ocultar el menú lateral" title="Menú">
                <x-icon name="panel-left" />
            </button>

            <div class="crumbs">
                <span>Papiers</span>
                <span class="sep" aria-hidden="true">/</span>
                <strong>@yield('seccion', 'Panel')</strong>
            </div>

            <div class="topbar__spacer"></div>

            <span class="chip chip--date">
                <x-icon name="calendar" :size="16" />
                <span data-fecha>{{ now()->format('d/m/Y') }}</span>
            </span>

            <details class="usermenu">
                <summary aria-label="Menú de usuario">
                    <span class="avatar" aria-hidden="true">{{ $iniciales }}</span>
                    <span class="usermenu__name">
                        {{ $partes[0] }}
                        @if ($rol)<span class="usermenu__role">{{ $rol }}</span>@endif
                    </span>
                    <x-icon name="chevron-down" :size="16" class="chev" />
                </summary>

                <div class="usermenu__panel">
                    <div class="usermenu__who">
                        <strong>{{ $nombre }}</strong>
                        @if ($rol)<span>{{ $rol }}</span>@endif
                    </div>
                    <a class="menu-item" href="{{ route('password.edit') }}"><x-icon name="key" :size="18" /> Cambiar contraseña</a>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="menu-item">
                            <x-icon name="log-out" :size="18" /> Cerrar sesión
                        </button>
                    </form>
                </div>
            </details>
        </header>

        <main class="page" id="contenido">
            @if (session('exito'))
                <div class="flash flash--ok" role="status" data-flash>
                    <x-icon name="check-circle" :size="20" />
                    <span>{{ session('exito') }}</span>
                </div>
            @endif
            @if (session('error'))
                <div class="flash flash--err" role="alert">
                    <x-icon name="alert" :size="20" />
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @yield('content')
        </main>

    </div>
</div>

{{-- Diálogo de confirmación para acciones destructivas (formularios con data-confirm) --}}
<dialog class="dialog" id="dlg-confirmar" aria-labelledby="dlg-titulo">
    <form method="dialog">
        <h3 id="dlg-titulo">¿Confirmar acción?</h3>
        <p id="dlg-texto"></p>
        <div class="dialog__actions">
            <button type="submit" value="cancelar" class="btn btn--ghost">Cancelar</button>
            <button type="submit" value="ok" class="btn btn--danger" id="dlg-ok">Confirmar</button>
        </div>
    </form>
</dialog>

</body>
</html>
