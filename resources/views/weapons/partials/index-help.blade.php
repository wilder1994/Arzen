@php
    $helpSections = [
        [
            'n' => 'A',
            'title' => __('Encabezado y conteos'),
            'where' => __('Header'),
            'steps' => [
                __('A la izquierda está el título Armas. A la derecha se ven los resultados del listado y cuántas armas hay seleccionadas.'),
                __('Esos conteos se actualizan al buscar, filtrar o marcar filas.'),
            ],
        ],
        [
            'n' => 'B',
            'title' => __('Buscar y operar'),
            'where' => __('Fila superior'),
            'steps' => [
                __('El buscador queda a la izquierda. Filtra por cliente, responsable, serie, marca o permiso.'),
                __('A la derecha están Operativas, Ver, Editar, Exportar y Nueva arma.'),
                __('Operativas, Todas o No operativas cambia el inventario visible. Ver y Editar se activan al seleccionar una fila.'),
            ],
        ],
        [
            'n' => 'C',
            'title' => __('Tabla y colores de estado'),
            'where' => __('Grilla'),
            'steps' => [
                __('La tabla ocupa el alto disponible: en pantallas grandes muestra más filas y en pantallas medianas menos. El buscador, las acciones y los encabezados quedan fijos. El desplazamiento vertical mueve solo las filas. El horizontal es la barra encima del pie.'),
                __('Cada encabezado tiene filtro tipo Excel. Los filtros se combinan. Limpiar filtros de columna deja el listado completo.'),
                __('Rojo: novedad, documento en proceso o permiso vencido. Naranja: permiso próximo a vencer. Amarillo: alerta preventiva. Ámbar: armerillo para mantenimiento. Violeta: arma en armero. Sin color: asignada o sin alerta.'),
            ],
        ],
        [
            'n' => 'D',
            'title' => __('Exportar'),
            'where' => __('Botón Exportar'),
            'steps' => [
                __('Exportar filtrado descarga las armas que ve con los filtros actuales. Exportar selección, solo las marcadas.'),
                __('Antes de descargar se confirma el formato Excel o CSV. El Excel colorea cada fila según la completitud de sus fotos e incluye una hoja de leyenda.'),
            ],
        ],
        [
            'n' => 'E',
            'title' => __('Nueva arma y ficha'),
            'where' => __('Fila superior y filas'),
            'steps' => [
                __('Nueva arma abre el alta. Al hacer clic en una fila se abre la ficha del arma.'),
                __('En la ficha están los datos, notas, documentos, destino, custodia, asignación y fotos.'),
            ],
        ],
        [
            'n' => 'F',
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
    :sub="__('Conteos, búsqueda, botones, colores de estado, exportación y ficha.')"
    :sections="$helpSections"
/>
