@php
    $helpSections = [
        [
            'n' => 'A',
            'title' => __('Panorama de novedades'),
            'where' => __('Cabecera y gráficas'),
            'steps' => [
                __('Las cifras de arriba cuentan las novedades abiertas, en proceso, con plazo vencido y cerradas.'),
                __('Las gráficas muestran la distribución por tipo, reportadas y cerradas, y las abiertas por dias.'),
                __('Si el filtro de año está en "Todos los años", las cifras incluyen todo el histórico.'),
            ],
        ],
        [
            'n' => 'B',
            'title' => __('Registrar una novedad'),
            'where' => __('Botón Nueva novedad'),
            'steps' => [
                __('Busque el arma por cliente, marca o serie y elija tipo y modalidad.'),
                __('Escriba una sola nota del reporte; el listado usa un resumen automático de esa nota.'),
                __('Adjunte PDF, Word o imagen si aplica (hasta 50 MB por archivo; puede subir varios).'),
                __('Algunos tipos exigen soporte; el formulario avisa cuando es obligatorio.'),
            ],
            'tip' => __('Si el tipo bloquea la operación, el arma queda fuera de servicio mientras el caso siga abierto.'),
        ],
        [
            'n' => 'C',
            'title' => __('Gestionar un caso y sus documentos'),
            'where' => __('Botón Gestionar o Ver caso'),
            'steps' => [
                __('El expediente deja Actividad y Documentos a la misma altura (50/50) con scroll interno en cada bloque.'),
                __('En Acción del caso elija Seguimiento o Cierre. El seguimiento registra hitos como recuperación, con soportes opcionales (hasta 50 MB).'),
                __('Cerrar expediente exige definir el resultado del cierre; un expediente cerrado se puede reabrir.'),
                __('Vista previa abre el PDF o imagen en un modal centrado; si el archivo no se puede mostrar, use Descargar.'),
            ],
            'tip' => __('Cada soporte se guarda una sola vez: no aparecerá duplicado en Documentos al cargar el mismo archivo.'),
        ],
        [
            'n' => 'D',
            'title' => __('Filtrar y buscar'),
            'where' => __('Barra de herramientas'),
            'steps' => [
                __('Busque por serie, código de arma, cliente u observación.'),
                __('Cambie entre abiertas, en proceso y cerradas con los botones de estado.'),
                __('Combine tipo, año y cliente; use Limpiar para volver al listado completo.'),
            ],
        ],
    ];
@endphp

<x-side-help
    :title="__('Ayuda de Novedades operativas')"
    :sub="__('Reportar y dar seguimiento a novedades de armas')"
    :intro="__('Aquí se registran las novedades operativas de las armas y se gestionan sus expedientes hasta el cierre.')"
    :sections="$helpSections"
/>
