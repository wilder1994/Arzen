@php
    $helpSections = [
        [
            'n' => 'A',
            'title' => __('Para qué sirve'),
            'where' => __('Vista'),
            'steps' => [
                __('Alertas muestra las revalidaciones vencidas, por vencer y sin alerta de las armas revalidables.'),
                __('Por vencer cubre la ventana de 120 días. Sin alerta son documentos fuera de esa ventana.'),
                __('Si faltan datos en Mi empresa, un aviso indica qué completar para generar las cartas.'),
            ],
        ],
        [
            'n' => 'B',
            'title' => __('Buscar y periodo'),
            'where' => __('Barra'),
            'steps' => [
                __('El buscador filtra las tres listas por cliente, tipo, serie, vencimiento, estado u observación, aunque el detalle esté cerrado.'),
                __('Las filas ocultas por la búsqueda se desmarcan.'),
                __('El control de calendario abre meses sueltos, aunque no sean seguidos, o un rango de fechas. Al elegir el periodo, el listado se actualiza solo.'),
                __('Limpiar, dentro del calendario, quita el periodo.'),
            ],
        ],
        [
            'n' => 'C',
            'title' => __('Tarjetas y selección'),
            'where' => __('Debajo de la barra'),
            'steps' => [
                __('Pulse Documentos vencidos, Documentos por vencer o Armas sin alertas para abrir el detalle debajo de la barra.'),
                __('Marque armas, use Seleccionar todo o Excluir no revalidables. Los encabezados filtran por columna.'),
                __('En vencidos y por vencer, Estado puede ser Vencido, Próximo a vencer o Alerta preventiva. Sin alertas muestra Sin alerta.'),
                __('El contador de seleccionadas se actualiza al marcar filas.'),
            ],
        ],
        [
            'n' => 'D',
            'title' => __('Relación y cartas'),
            'where' => __('Barra'),
            'steps' => [
                __('Ver relación y Descargar relación se activan cuando hay al menos un arma marcada.'),
                __('Ver relación abre la vista previa de las cartas. Descargar relación genera el archivo.'),
                __('Si faltan datos de Mi empresa, aparece un aviso compacto con el enlace para completarlos, sin código de error.'),
                __('Volver regresa a Reportes.'),
            ],
        ],
    ];
@endphp

<x-side-help
    :title="__('Cómo usar Alertas')"
    :sub="__('Vencimientos, periodo y cartas de revalidación.')"
    :intro="__('Elija el periodo, abra una tarjeta, marque las armas y vea o descargue la relación.')"
    :sections="$helpSections"
/>
