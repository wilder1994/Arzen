@php
    $helpSections = [
        [
            'n' => 'A',
            'title' => __('Para qué sirve'),
            'where' => __('Vista'),
            'steps' => [
                __('Lista las armas en armerillo, pendientes de mantenimiento o en armero.'),
                __('No son novedades operativas: hurtos, pérdidas, incautaciones y bajas van en Novedades operativas.'),
                __('Las cifras de arriba cuentan Armerillo, Armerillo — Para mantenimiento y Armero / taller dentro de su alcance.'),
                __('Esta vista no tiene buscador ni filtros.'),
            ],
        ],
        [
            'n' => 'B',
            'title' => __('Listado'),
            'where' => __('Tabla'),
            'steps' => [
                __('Cada fila muestra estado, puesto, serie, cliente y responsable.'),
                __('Ver arma abre la ficha del arma.'),
                __('Volver a reportes regresa al centro de reportes.'),
                __('Si no hay armas en su alcance, aparece el aviso No hay armas en puestos de custodia o taller en su alcance.'),
            ],
        ],
    ];
@endphp

<x-side-help
    :title="__('Cómo usar Custodia y taller')"
    :sub="__('Armerillo, mantenimiento y armero.')"
    :intro="__('Revise las armas fuera de puesto operativo y abra la ficha si necesita el detalle.')"
    :sections="$helpSections"
/>
