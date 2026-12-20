@php
    $helpSections = [
        [
            'n' => 'A',
            'title' => __('Para qué sirve'),
            'where' => __('Vista'),
            'steps' => [
                __('Inicio resume el inventario, las novedades, la custodia y las revalidaciones según su rol.'),
                __('El administrador ve el sistema completo. El auditor ve una vista global de consulta. El responsable ve solo su operación.'),
                __('La hora de Actualizado avanza en pantalla. Las cifras se recargan solas cuando cambia un arma, un cliente, una transferencia, una asignación, el mapa, un puesto, un trabajador o una novedad.'),
            ],
        ],
        [
            'n' => 'B',
            'title' => __('Cifras y accesos'),
            'where' => __('Parte superior'),
            'steps' => [
                __('Clientes, Puestos, Trabajadores y Transferencias pendientes abren el módulo correspondiente si su usuario puede verlo.'),
                __('Total, No operativas y En inventario abren el listado de armas con ese alcance.'),
                __('Incautadas abre las novedades de incautación en trámite.'),
                __('Vencidos y Por vencer abren Alertas si su usuario es administrador o auditor. Por vencer cubre la ventana de 120 días.'),
            ],
        ],
        [
            'n' => 'C',
            'title' => __('Operación por responsable'),
            'where' => __('Tabla'),
            'steps' => [
                __('Busque un responsable por nombre o zona. Todos los responsables quita el filtro.'),
                __('Ese filtro solo recorta esta tabla. Las cifras de arriba y las gráficas no cambian.'),
                __('Cada fila muestra armas, munición, proveedores, novedades abiertas, cerradas y el total de reportes.'),
                __('Las novedades abiertas se resaltan cuando hay casos pendientes.'),
            ],
        ],
        [
            'n' => 'D',
            'title' => __('Gráficas'),
            'where' => __('Tablero'),
            'steps' => [
                __('Novedades reportadas y cerradas compara el flujo en el tiempo. % documentos vigentes muestra el cumplimiento de revalidación.'),
                __('Novedades abiertas por tipo, Aging de casos abiertos y Custodia y taller muestran las cantidades sobre cada barra.'),
                __('Renovaciones por mes se filtra con el selector de Año. Transferencias en el tiempo muestra el flujo de envíos.'),
                __('Las gráficas se consultan con el cursor. Un clic en la gráfica no abre otro módulo.'),
            ],
            'tip' => __('Si una gráfica no tiene datos para el filtro actual, aparece el aviso Sin datos para el filtro actual.'),
        ],
    ];
@endphp

<x-side-help
    :title="__('Cómo usar Inicio')"
    :sub="__('Indicadores, responsables y gráficas.')"
    :intro="__('Revise el alcance de su rol, abra un indicador para ir al módulo y use las gráficas para ver la operación.')"
    :sections="$helpSections"
/>
