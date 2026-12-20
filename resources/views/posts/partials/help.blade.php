@php
    $helpSections = [
        [
            'n' => 'A',
            'title' => __('Para qué sirve'),
            'where' => __('Vista'),
            'steps' => [
                __('Un puesto es un punto de servicio dentro de una instalación: una portería, una garita o una ruta. Toma la ubicación de esa instalación.'),
                __('El listado de Puestos muestra cada puesto con su cliente, instalación y estado. La ficha operativa está en la instalación: ahí se asignan personas y armas.'),
            ],
        ],
        [
            'n' => 'B',
            'title' => __('Listado'),
            'where' => __('Búsqueda'),
            'steps' => [
                __('El buscador filtra por nombre o dirección mientras escribe. Cliente y Estado acotan la lista. Limpiar vuelve a los puestos activos.'),
                __('Historial abre los cambios de ese puesto. Editar abre el formulario. Archivar deja a las personas y las armas sin puesto; Reactivar lo vuelve a activar.'),
            ],
        ],
        [
            'n' => 'C',
            'title' => __('Ficha del puesto'),
            'where' => __('Instalación'),
            'steps' => [
                __('En la instalación, Agregar puesto pide solo el nombre. El puesto queda en esa sede y toma su ubicación.'),
                __('La tarjeta tiene dos columnas: Personas y Armas. Cada una tiene su propio buscador, Agregar y Quitar.'),
                __('Personas busca por nombre o cédula. Armas busca por serie, permiso, tipo o calibre y solo muestra armas de ese cliente.'),
                __('Si la persona o el arma ya estaban en otro puesto, Agregar pide confirmar el traslado. Quitar las deja sin puesto.'),
                __('Editar, en la tarjeta, solo cambia el nombre.'),
            ],
        ],
        [
            'n' => 'D',
            'title' => __('Alta y edición'),
            'where' => __('Formulario'),
            'steps' => [
                __('Nuevo puesto, desde el listado, pide cliente e instalación, nombre y notas opcionales.'),
                __('El nombre no se puede repetir dentro de la misma instalación.'),
                __('Al editar desde el listado se puede cambiar instalación, nombre y notas. La nota del cambio es obligatoria y queda en el historial.'),
            ],
            'tip' => __('Al archivar un puesto, las armas que tenía asignadas quedan sin asignación interna activa.'),
        ],
    ];
@endphp

<x-side-help
    :title="__('Cómo usar Puestos')"
    :sub="__('Listado, ficha, personas y armas.')"
    :intro="__('Busque un puesto, ábralo en su instalación o cree uno nuevo. Personas y armas se asignan en la tarjeta.')"
    :sections="$helpSections"
/>
