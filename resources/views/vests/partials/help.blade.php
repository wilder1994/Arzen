@php
    $helpSections = [
        [
            'n' => 'A',
            'title' => __('Para qué sirve'),
            'where' => __('Ficha'),
            'steps' => [
                __('La ficha muestra el chaleco: serie, estado de vencimiento, datos, asignación y fotos.'),
                __('Editar abre el formulario. Volver al listado regresa al inventario de chalecos.'),
            ],
        ],
        [
            'n' => 'B',
            'title' => __('Datos del chaleco'),
            'where' => __('Columna izquierda'),
            'steps' => [
                __('Consulte marca, lote, talla, fabricación, vencimiento y días restantes.'),
                __('El estado puede ser Vigente, Preventivo, Crítico, Vencido o Sin fecha, con el mismo color del inventario.'),
            ],
        ],
        [
            'n' => 'C',
            'title' => __('Asignación'),
            'where' => __('Columna derecha'),
            'steps' => [
                __('Muestra cliente, trabajador, cédula, puesto y responsable del dispositivo.'),
                __('Si no hay trabajador, se lee Sin asignar.'),
            ],
        ],
        [
            'n' => 'D',
            'title' => __('Notas y fotos'),
            'where' => __('Parte inferior'),
            'steps' => [
                __('Las notas aparecen solo si el chaleco tiene texto guardado.'),
                __('Las fotos cubren 2 vistas completas y 2 placas de serie. Con permiso de edición puede activar la edición, cargar, reemplazar o eliminar cada una.'),
            ],
        ],
    ];
@endphp

<x-side-help
    :title="__('Cómo usar la ficha del chaleco')"
    :sub="__('Datos, asignación y fotos.')"
    :intro="__('Revise el estado y la asignación. Use Editar para cambiar datos o fotos.')"
    :sections="$helpSections"
/>
