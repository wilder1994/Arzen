@php
    $helpSections = [
        [
            'n' => 'A',
            'title' => __('Para qué sirve'),
            'where' => __('Vista'),
            'steps' => [
                __('El mapa muestra la ubicación operativa de las armas visibles para su usuario.'),
                __('Cada pin teal marca un punto. El número blanco indica cuántas armas hay en ese lugar. Si pasa de 99, se lee 99+.'),
                __('Al abrir el mapa, la vista se ajusta para cubrir todos los pines.'),
            ],
        ],
        [
            'n' => 'B',
            'title' => __('Buscador'),
            'where' => __('Borde derecho'),
            'steps' => [
                __('Escriba al menos 2 caracteres de serie, tipo, cliente, lugar o código interno.'),
                __('Elija un resultado: el mapa se acerca a ese pin y abre la ficha del punto.'),
                __('Limpiar borra la búsqueda y cierra los resultados.'),
            ],
        ],
        [
            'n' => 'C',
            'title' => __('Controles'),
            'where' => __('Borde derecho'),
            'steps' => [
                __('Mapa y Satélite cambian el tipo de vista. El mapa abre en Satélite.'),
                __('Los botones − y + alejan o acercan. El botón de pantalla completa agranda el mapa; púlselo otra vez para salir.'),
            ],
        ],
        [
            'n' => 'D',
            'title' => __('Pines y ficha del punto'),
            'where' => __('Mapa'),
            'steps' => [
                __('Un clic en un pin abre la lista de armas de ese lugar: cliente, instalación, puesto o trabajador, serie y tipo.'),
                __('Ver arma abre la ficha del arma. Al volver, el sistema regresa al mapa.'),
                __('Si varios pines quedan juntos, el número suma esas armas. Un clic acerca el grupo; al máximo zoom, abre la lista.'),
                __('Un clic fuera del pin o de la lista cierra la ficha del punto.'),
            ],
            'tip' => __('Este mapa consulta ubicaciones. Para marcar o cambiar coordenadas use el selector de mapa en la ficha del cliente, la instalación, Mi empresa o el proveedor.'),
        ],
    ];
@endphp

<x-side-help
    :title="__('Cómo usar el Mapa')"
    :sub="__('Pines, buscador y controles compactos.')"
    :intro="__('Busque un arma, pulse un pin teal y abra la ficha del punto. Los controles quedan en el borde derecho.')"
    :sections="$helpSections"
/>
