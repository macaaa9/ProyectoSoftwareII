{{-- Campos de un proveedor. Variable: $proveedor (null al crear) --}}
<x-campo nombre="name" etiqueta="Nombre" :valor="$proveedor['name'] ?? ''" :requerido="true" maxlength="255" placeholder="Ej. Distribuidora Escolar" />
<x-campo nombre="tax_id" etiqueta="NIT" :valor="$proveedor['tax_id'] ?? ''" :requerido="true" maxlength="30" placeholder="Ej. 900123456-7" ayuda="Único por proveedor. No se puede repetir." />
<x-campo nombre="phone" etiqueta="Teléfono" :valor="$proveedor['phone'] ?? ''" maxlength="30" />
<x-campo nombre="email" etiqueta="Correo" tipo="email" :valor="$proveedor['email'] ?? ''" maxlength="255" />
