{{-- Formulario de producto (crear / editar). Variables: $producto (null al crear), $categorias, $proveedores --}}
@php
    $esEdicion = ! empty($producto);
    $opcionesCategoria = [];
    foreach ($categorias as $c) { $opcionesCategoria[$c['id']] = $c['name']; }
@endphp

@if (count($categorias) === 0)
    <div class="notice">
        <x-icon name="alert" :size="20" />
        <span>Aún no hay categorías. Crea una antes de registrar productos.</span>
        <a class="btn btn--sm btn--ghost" href="{{ route('categories.index') }}">Ir a categorías</a>
    </div>
@endif

<form method="POST" action="{{ $esEdicion ? route('products.update', $producto['id']) : route('products.store') }}" class="form">
    @csrf
    @if ($esEdicion)
        @method('PUT')
    @endif

    <x-errores-generales />

    <div class="fgrid">
        <x-campo nombre="code" etiqueta="Código" :valor="$producto['code'] ?? ''" :requerido="true" maxlength="50" placeholder="Ej. NB-001" ayuda="Único por producto. No se puede repetir." />
        <x-campo nombre="name" etiqueta="Nombre" :valor="$producto['name'] ?? ''" :requerido="true" maxlength="255" placeholder="Ej. Cuaderno cuadriculado 100 hojas" />

        <x-seleccion nombre="category_id" etiqueta="Categoría" :opciones="$opcionesCategoria" :valor="$producto['category_id'] ?? ''" vacio="Selecciona una categoría" :requerido="true" />

        <x-seleccion nombre="supplier_id" etiqueta="Proveedor" :opciones="$proveedores" :valor="$producto['supplier_id'] ?? ''" vacio="Sin proveedor" ayuda="Opcional: a quién se le compra." />

        <div>
            <x-campo nombre="unit" etiqueta="Unidad de medida" :valor="$producto['unit'] ?? ''" :requerido="true" maxlength="30" list="unidades" placeholder="Ej. Unidad" />
            <datalist id="unidades">
                <option value="Unidad"><option value="Caja"><option value="Paquete"><option value="Resma"><option value="Docena"><option value="Set">
            </datalist>
        </div>

        <x-campo nombre="price" etiqueta="Precio de venta (COP)" tipo="number" :valor="$producto['price'] ?? ''" :requerido="true" min="0" step="0.01" placeholder="0" />

        <div class="span-2">
            <x-campo nombre="description" etiqueta="Descripción" tipo="textarea" :valor="$producto['description'] ?? ''" maxlength="2000" placeholder="Opcional: marca, tamaño, color…" />
        </div>
    </div>

    @unless ($esEdicion)
        <div class="form-section">
            <h3>Inventario inicial</h3>
            <p>Opcional. Si indicas el stock inicial, el producto queda registrado en inventario y aparece en Existencias y en el Kardex.</p>
            <div class="fgrid">
                <x-campo nombre="stock_inicial" etiqueta="Stock inicial" tipo="number" min="0" step="1" placeholder="Ej. 50" />
                <x-campo nombre="stock_minimo" etiqueta="Stock mínimo" tipo="number" min="0" step="1" placeholder="Ej. 10" ayuda="En este valor o por debajo, el producto se marca como stock bajo." />
                <x-campo nombre="stock_maximo" etiqueta="Stock máximo" tipo="number" min="1" step="1" placeholder="Ej. 100" ayuda="Debe ser mayor que el mínimo. Se usa para sugerir cuánto reponer." />
                <div>
                    <x-campo nombre="ubicacion" etiqueta="Ubicación en bodega" maxlength="255" placeholder="Ej. Estante A-3" />
                </div>
            </div>
        </div>
    @endunless

    <div class="form-actions">
        <a class="btn btn--ghost" href="{{ $esEdicion ? route('products.show', $producto['id']) : route('products.index') }}">Cancelar</a>
        <button type="submit" class="btn btn--primary"><x-icon name="save" :size="18" /> {{ $esEdicion ? 'Guardar cambios' : 'Crear producto' }}</button>
    </div>
</form>
