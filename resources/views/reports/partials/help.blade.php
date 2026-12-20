@php
    $helpSections = [
        [
            'n' => 'A',
            'title' => __('Para qué sirve'),
            'where' => __('Vista'),
            'steps' => [
                __('Reportes reúne el estado del inventario, las novedades operativas y la custodia o taller.'),
                __('Las cifras de arriba cuentan armas, armas sin destino (si su rol las ve), novedades abiertas y armas en custodia o taller.'),
                __('El responsable ve solo su alcance. El administrador y el auditor ven el sistema completo.'),
                __('Esta vista no tiene buscador ni descargas. Cada tarjeta abre su reporte.'),
            ],
        ],
        [
            'n' => 'B',
            'title' => __('Inventario por responsable'),
            'where' => __('Tarjeta Consulta'),
            'steps' => [
                __('Abre el recuento de clientes, instalaciones, trabajadores, puestos, armas, cargadores y munición de cada cartera.'),
                __('La cifra de la tarjeta muestra armas sin destino para administrador o auditor, y armas asignadas para el responsable.'),
            ],
        ],
        [
            'n' => 'C',
            'title' => __('Novedades operativas'),
            'where' => __('Tarjeta Seguimiento'),
            'steps' => [
                __('Abre hurtos, pérdidas, incautaciones y bajas. No incluye mantenimiento ni armerillo.'),
                __('La cifra de la tarjeta cuenta las novedades abiertas.'),
            ],
        ],
        [
            'n' => 'D',
            'title' => __('Custodia y taller'),
            'where' => __('Tarjeta Operación'),
            'steps' => [
                __('Abre las armas que están en armerillo, pendientes de mantenimiento o en armero.'),
                __('La cifra de la tarjeta cuenta las armas en custodia o taller.'),
            ],
        ],
    ];
@endphp

<x-side-help
    :title="__('Cómo usar Reportes')"
    :sub="__('Inventario, novedades y custodia.')"
    :intro="__('Elija una tarjeta para abrir el reporte. Cada submódulo tiene su propia ayuda.')"
    :sections="$helpSections"
/>
