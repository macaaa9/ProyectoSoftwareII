{{-- Campos de una bodega. Variable: $bodega (null al crear) --}}
<x-campo nombre="name" etiqueta="Nombre" :valor="$bodega['name'] ?? ''" :requerido="true" maxlength="255" placeholder="Ej. Bodega norte" />
<x-campo nombre="location" etiqueta="Dirección o ubicación" :valor="$bodega['location'] ?? ''" maxlength="255" placeholder="Ej. Calle 10 # 20-30" />
