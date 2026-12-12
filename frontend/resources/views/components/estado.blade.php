{{-- Estado vacío o de error. tipo: vacio | error --}}
@props(['tipo' => 'vacio', 'titulo', 'mensaje' => null, 'reintentar' => false, 'compacto' => false])
<div {{ $attributes->class(['state', 'state--inline' => $compacto]) }} role="{{ $tipo === 'error' ? 'alert' : 'status' }}">
    <span class="tile {{ $tipo === 'error' ? 'tile--crit' : '' }}">
        <x-icon :name="$tipo === 'error' ? 'cloud-off' : 'inbox'" :size="26" />
    </span>
    <h3>{{ $titulo }}</h3>
    @if ($mensaje)
        <p>{{ $mensaje }}</p>
    @endif
    @if ($reintentar)
        <a class="btn btn--ghost btn--sm" href="{{ request()->fullUrl() }}"><x-icon name="refresh" :size="16" /> Reintentar</a>
    @endif
    {{ $slot }}
</div>
