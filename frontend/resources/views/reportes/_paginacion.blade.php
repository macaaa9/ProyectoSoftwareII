@if (($paginas ?? 1) > 1)
    <nav class="d-flex gap-2 align-items-center mt-2">
        @if ($pagina > 1)
            <a class="btn btn-sm btn-outline-dark" href="{{ request()->fullUrlWithQuery(['pagina' => $pagina - 1]) }}">Anterior</a>
        @endif
        <span class="text-muted">Página {{ $pagina }} de {{ $paginas }}</span>
        @if ($pagina < $paginas)
            <a class="btn btn-sm btn-outline-dark" href="{{ request()->fullUrlWithQuery(['pagina' => $pagina + 1]) }}">Siguiente</a>
        @endif
    </nav>
@endif
