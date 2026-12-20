@php
    $helpSections = [
        [
            'n' => 'A',
            'title' => __('Para qué sirve'),
            'where' => __('Vista'),
            'steps' => [
                __('Muestra lo que tiene a su cargo cada responsable: cartera, armas, cargadores y munición.'),
                __('Arriba se cuentan responsables, armas y, si aplica, armas sin destino.'),
                __('El responsable ve solo su fila. El administrador y el auditor ven todas las carteras.'),
            ],
        ],
        [
            'n' => 'B',
            'title' => __('Buscar'),
            'where' => __('Barra'),
            'steps' => [
                __('Busque por nombre o correo del responsable y pulse Enter.'),
                __('Limpiar quita la búsqueda. Volver a reportes regresa al centro de reportes.'),
                __('Las filas no abren otra vista y esta consulta no descarga un archivo.'),
            ],
        ],
        [
            'n' => 'C',
            'title' => __('Columnas'),
            'where' => __('Tabla'),
            'steps' => [
                __('Clientes, instalaciones, trabajadores y puestos son los de la cartera, sin archivados. Armerillos es el subtotal de puestos de custodia.'),
                __('Armas son las asignaciones activas. En custodia son las que están en armerillo, taller o armero.'),
                __('Cargadores y munición se parten en armerillo y armas. Asignar a un arma descuenta del stock: no se cuentan dos veces.'),
                __('La fila Sin responsable / sin destino reúne armas sin destino, clientes sin cartera y armerillos sin dueño. Solo aparece para administrador o auditor, y solo si no hay búsqueda. El total cierra la tabla.'),
            ],
            'tip' => __('Cómo se cuenta cada columna, debajo de la tabla, explica el mismo criterio.'),
        ],
    ];
@endphp

<x-side-help
    :title="__('Cómo usar Inventario por responsable')"
    :sub="__('Cartera, armas, cargadores y munición.')"
    :intro="__('Busque un responsable y lea cada columna. El total cierra el inventario.')"
    :sections="$helpSections"
/>
