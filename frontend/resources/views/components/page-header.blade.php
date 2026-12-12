@props(['titulo', 'descripcion' => null])
<header class="page-head">
    <div>
        <h1 class="page-title">{{ $titulo }}</h1>
        @if ($descripcion)
            <p class="page-desc">{{ $descripcion }}</p>
        @endif
    </div>
    @isset($acciones)
        @if (! $acciones->isEmpty())
            <div class="page-actions">{{ $acciones }}</div>
        @endif
    @endisset
</header>
