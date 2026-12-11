@extends('layouts.app')

@section('title', 'Productos | Papiers')

@section('content')

<div class="container-fluid">

    <h2 class="mb-1">Productos</h2>
    <p class="text-muted mb-3">Catálogo de ms-catalog · búsqueda por nombre o código</p>

    <form method="GET" action="{{ route('products.index') }}" class="row g-2 mb-3">
        <div class="col-md-5">
            <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Buscar por nombre o código">
        </div>
        <div class="col-auto">
            <button class="btn btn-dark">Buscar</button>
            @if ($q !== '')
                <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">Limpiar</a>
            @endif
        </div>
    </form>

    @if (! empty($apiError))
        <div class="alert alert-danger">No fue posible consultar los productos. Revisa la conexión con el API Gateway.</div>
    @else
        <div class="card shadow-sm">
            <div class="card-body">
                <p class="text-muted">{{ $total }} productos{{ $q !== '' ? ' para "' . $q . '"' : '' }}</p>

                @if (count($productos) > 0)
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr><th>ID</th><th>Código</th><th>Nombre</th><th>Categoría</th><th>Unidad</th><th class="text-end">Precio</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($productos as $p)
                                    <tr>
                                        <td>{{ $p['id'] ?? '-' }}</td>
                                        <td>{{ $p['code'] ?? '-' }}</td>
                                        <td>{{ $p['name'] ?? '-' }}</td>
                                        <td>{{ $p['category']['name'] ?? '-' }}</td>
                                        <td>{{ $p['unit'] ?? '-' }}</td>
                                        <td class="text-end">$ {{ number_format((float) ($p['price'] ?? 0), 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($paginas > 1)
                        <nav class="d-flex gap-2 align-items-center">
                            @if ($pagina > 1)
                                <a class="btn btn-sm btn-outline-dark" href="{{ route('products.index', ['q' => $q, 'page' => $pagina - 1]) }}">Anterior</a>
                            @endif
                            <span class="text-muted">Página {{ $pagina }} de {{ $paginas }}</span>
                            @if ($pagina < $paginas)
                                <a class="btn btn-sm btn-outline-dark" href="{{ route('products.index', ['q' => $q, 'page' => $pagina + 1]) }}">Siguiente</a>
                            @endif
                        </nav>
                    @endif
                @else
                    <p class="text-muted mb-0">No se encontraron productos.</p>
                @endif
            </div>
        </div>
    @endif

</div>

@endsection
