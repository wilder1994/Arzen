@php
    $helpSections = [
        [
            'n' => 'A',
            'title' => __('Cartera del responsable'),
            'where' => __('Vista'),
            'steps' => [
                __('Esta vista asigna clientes a un responsable. Arriba se cuentan asignados, bloqueados y disponibles.'),
                __('Asignaciones, en el encabezado, vuelve al listado de carteras.'),
            ],
        ],
        [
            'n' => 'B',
            'title' => __('Buscar y filtrar'),
            'where' => __('Barra'),
            'steps' => [
                __('Buscar cliente filtra por nombre. Todos, Asignados, Disponibles y Bloqueados acotan la lista.'),
                __('La barra indica cuántos clientes quedan visibles con el filtro actual.'),
                __('Seleccionar visibles marca los clientes que se ven. Limpiar visibles los desmarca.'),
                __('Un cliente bloqueado tiene armas asignadas. Puede desmarcarlo, pero al guardar el sistema lo rechaza hasta reasignar o transferir esas armas.'),
            ],
        ],
        [
            'n' => 'C',
            'title' => __('Guardar asignaciones'),
            'where' => __('Barra inferior'),
            'steps' => [
                __('Marque o desmarque clientes y pulse Guardar asignaciones. Cancelar vuelve al listado sin guardar.'),
                __('La barra inferior cuenta los clientes seleccionados.'),
            ],
        ],
        [
            'n' => 'D',
            'title' => __('Transferir cartera'),
            'where' => __('Panel derecho'),
            'steps' => [
                __('El panel Selección cuenta clientes y armas marcados.'),
                __('Elija un usuario destino distinto y pulse Transferir. El sistema pide confirmar origen, destino, clientes y armas.'),
                __('Las armas activas de los clientes seleccionados pasan al destino. Editar selección cierra el modal para ajustar la marca.'),
            ],
            'tip' => __('Si no hay clientes marcados, Transferir avisa que debe seleccionar al menos uno.'),
        ],
    ];
@endphp

<x-side-help
    :title="__('Cómo gestionar una cartera')"
    :sub="__('Asignar clientes y transferir armas.')"
    :intro="__('Marque los clientes de este responsable, guarde la cartera o transfiérala a otro usuario.')"
    :sections="$helpSections"
/>
