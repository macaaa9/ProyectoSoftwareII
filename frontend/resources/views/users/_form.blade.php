{{-- Formulario de usuario. Variables: $usuario (null al crear), $roles, $yoId (solo al editar) --}}
@php
    $esEdicion = ! empty($usuario);
    $opcionesRol = [];
    foreach ($roles as $r) { $opcionesRol[$r['id']] = $r['name'] . (! empty($r['description']) ? ' · ' . $r['description'] : ''); }
    $esYo = $esEdicion && (int) $usuario['id'] === (int) ($yoId ?? 0);
@endphp

<form method="POST" action="{{ $esEdicion ? route('users.update', $usuario['id']) : route('users.store') }}" class="form" autocomplete="off">
    @csrf
    @if ($esEdicion)
        @method('PUT')
        <input type="hidden" name="rol_actual" value="{{ $usuario['role_id'] ?? '' }}">
    @endif

    <x-errores-generales />

    <div class="fgrid">
        <x-campo nombre="name" etiqueta="Nombre completo" :valor="$usuario['name'] ?? ''" :requerido="true" maxlength="255" />
        <x-campo nombre="email" etiqueta="Correo electrónico" tipo="email" :valor="$usuario['email'] ?? ''" :requerido="true" maxlength="255" autocomplete="off" />

        <div class="span-2">
            <x-seleccion nombre="role_id" etiqueta="Rol" :opciones="$opcionesRol" :valor="$usuario['role_id'] ?? ''" vacio="Selecciona un rol" :requerido="true"
                         :ayuda="$esYo ? 'No puedes cambiar tu propio rol.' : 'Administrator gestiona todo el sistema; los demás roles consultan y registran movimientos de stock.'" />
        </div>

        @if ($esYo)
            <p class="help span-2">Para cambiar tu contraseña, usa <a class="link" href="{{ route('password.edit') }}">Cambiar contraseña</a>.</p>
        @else
            <x-campo nombre="password" :etiqueta="$esEdicion ? 'Nueva contraseña' : 'Contraseña'" tipo="password" :requerido="! $esEdicion" minlength="8" autocomplete="new-password"
                     :ayuda="$esEdicion ? 'Déjala vacía para conservar la actual.' : 'Mínimo 8 caracteres.'" />
            <x-campo nombre="password_confirmation" etiqueta="Confirmar contraseña" tipo="password" :requerido="! $esEdicion" minlength="8" autocomplete="new-password" />
        @endif
    </div>

    <div class="form-actions">
        <a class="btn btn--ghost" href="{{ route('users.index') }}">Cancelar</a>
        <button type="submit" class="btn btn--primary"><x-icon name="save" :size="18" /> {{ $esEdicion ? 'Guardar cambios' : 'Crear usuario' }}</button>
    </div>
</form>
