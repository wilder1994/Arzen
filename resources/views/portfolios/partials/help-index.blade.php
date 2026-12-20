@php
    $helpSections = [
        [
            'n' => 'A',
            'title' => __('Para qué sirve'),
            'where' => __('Vista'),
            'steps' => [
                __('Asignaciones muestra la cartera de cada responsable: clientes a su cargo y armas activas.'),
                __('Arriba se cuentan responsables, clientes asignados y armas activas.'),
                __('Solo el administrador entra a este módulo.'),
            ],
        ],
        [
            'n' => 'B',
            'title' => __('Listado'),
            'where' => __('Tabla'),
            'steps' => [
                __('Buscar responsable filtra por nombre mientras escribe. El correo y el rol no entran en esa búsqueda.'),
                __('Reparto de armas muestra cómo se distribuyen las armas activas entre responsables.'),
                __('Cada fila trae usuario, correo, rol Administrador o Responsable, cantidad de clientes y una barra de armas activas.'),
                __('Gestionar abre la cartera de ese responsable.'),
                __('Si la búsqueda no encuentra a nadie, aparece Sin resultados.'),
            ],
        ],
    ];
@endphp

<x-side-help
    :title="__('Cómo usar Asignaciones')"
    :sub="__('Carteras por responsable.')"
    :intro="__('Busque un responsable y pulse Gestionar para asignar o transferir clientes.')"
    :sections="$helpSections"
/>
