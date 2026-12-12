{{-- Botón para dar de baja o reactivar. Variables: $p (proveedor), $icono (solo el icono) --}}
@if ($p['active'] ?? true)
    <form method="POST" action="{{ route('proveedores.destroy', $p['id']) }}"
          data-confirm-titulo="¿Desactivar proveedor?"
          data-confirm="«{{ $p['name'] }}» no se podrá elegir en órdenes ni productos nuevos. Su historial se conserva y podrás reactivarlo."
          data-confirm-boton="Desactivar">
        @csrf
        @method('DELETE')
        <button type="submit" class="{{ $icono ? 'icon-action icon-action--danger' : 'btn btn--ghost-danger' }}" title="Desactivar" aria-label="Desactivar {{ $p['name'] }}"><x-icon name="power" :size="17" />@unless ($icono) Desactivar @endunless</button>
    </form>
@else
    <form method="POST" action="{{ route('proveedores.activate', $p['id']) }}">
        @csrf
        <button type="submit" class="{{ $icono ? 'icon-action icon-action--ok' : 'btn btn--primary' }}" title="Reactivar" aria-label="Reactivar {{ $p['name'] }}"><x-icon name="power" :size="17" />@unless ($icono) Reactivar @endunless</button>
    </form>
@endif
