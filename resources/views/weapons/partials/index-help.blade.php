@php
    $helpSections = [
        [
            'n' => 'A',
            'title' => __('Buscar y filtrar'),
            'where' => __('Encabezados de la tabla'),
            'steps' => [
                __('Cada encabezado tiene su filtro tipo Excel; los filtros se combinan y aplican sobre todas las armas operativas.'),
                __('Limpiar filtros de columna deja el listado completo.'),
            ],
        ],
        [
            'n' => 'B',
            'title' => __('Exportar'),
            'where' => __('Parte superior'),
            'steps' => [
                __('Exportar filtrado descarga las armas que ve con los filtros actuales; Exportar selección, solo las marcadas.'),
                __('El Excel colorea cada fila según la completitud de sus fotos e incluye una hoja de leyenda.'),
            ],
        ],
        [
            'n' => 'C',
            'title' => __('Nueva arma y ficha'),
            'where' => __('Parte superior y filas'),
            'steps' => [
                __('Nueva arma abre el alta. Al hacer clic en una fila se abre la ficha del arma.'),
                __('En la ficha están los datos, notas, documentos, destino, custodia, asignación y fotos.'),
            ],
        ],
        [
            'n' => 'D',
            'title' => __('Columna Impronta'),
            'where' => __('Tabla'),
            'steps' => [
                __('Solo es de lectura: se marca cuando se acepta la foto de impronta enviada por el usuario de campo en Revista armas.'),
                __('Vale durante el ciclo programado para ese usuario de campo (cada cuántos meses y qué días).'),
            ],
        ],
    ];
@endphp

<x-side-help
    :title="__('Cómo usar el listado de armas')"
    :sub="__('Buscar, filtrar, exportar y abrir la ficha.')"
    :sections="$helpSections"
/>