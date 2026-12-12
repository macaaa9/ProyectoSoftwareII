{{-- Paginación numerada. $param es el nombre del parámetro de la URL (pagina | page). --}}
@props(['pagina' => 1, 'paginas' => 1, 'param' => 'pagina'])
@php
    $pagina = max(1, (int) $pagina);
    $paginas = max(1, (int) $paginas);
    $url = fn (int $n) => request()->fullUrlWithQuery([$param => $n]);

    $visibles = collect([1, $paginas, $pagina - 1, $pagina, $pagina + 1])
        ->filter(fn ($n) => $n >= 1 && $n <= $paginas)
        ->unique()->sort()->values();
@endphp
@if ($paginas > 1)
    <nav class="pager" aria-label="Paginación">
        @if ($pagina > 1)
            <a href="{{ $url($pagina - 1) }}" rel="prev" aria-label="Página anterior"><x-icon name="chevron-left" :size="16" /></a>
        @endif

        @foreach ($visibles as $i => $n)
            @if ($i > 0 && $n - $visibles[$i - 1] > 1)
                <span class="gap" aria-hidden="true">…</span>
            @endif
            @if ($n === $pagina)
                <span class="is-current" aria-current="page">{{ $n }}</span>
            @else
                <a href="{{ $url($n) }}" aria-label="Ir a la página {{ $n }}">{{ $n }}</a>
            @endif
        @endforeach

        @if ($pagina < $paginas)
            <a href="{{ $url($pagina + 1) }}" rel="next" aria-label="Página siguiente"><x-icon name="chevron-right" :size="16" /></a>
        @endif
    </nav>
@endif
