@php
    $helpSections = [
        [
            'n' => 'A',
            'title' => __('Para qué sirve'),
            'where' => __('Vista'),
            'steps' => [
                __('Aquí se sube el archivo ya diligenciado. Formatos descarga las plantillas; Cargas masivas las recibe, valida y ejecuta.'),
                __('Los formatos de armas, clientes y trabajadores que se descargan en Formatos son los mismos que este módulo acepta. Chalecos se descarga en Formatos y se sube en Subir chalecos.'),
            ],
        ],
        [
            'n' => 'B',
            'title' => __('Listado'),
            'where' => __('Búsqueda'),
            'steps' => [
                __('El listado muestra solo lotes ya ejecutados. El buscador filtra por nombre de archivo o tipo: armas, clientes o trabajadores.'),
                __('Ver abre el resultado del lote: crear, actualizar, sin cambios y errores.'),
            ],
        ],
        [
            'n' => 'C',
            'title' => __('Formatos aceptados'),
            'where' => __('Carga'),
            'steps' => [
                __('Armas: TIPO DE ARMA, MARCA ARMA, No. SERIE, CALIBRE, CAPACIDAD, TIPO PERMISO, No. PERMISO y FECHA VENCIMIENTO SALVOCONDUCTO. Acepta xlsx, csv o txt.'),
                __('Clientes: el formato de Formatos o el Excel de clientes de Zentra. Obligatorios: nombre comercial y número de documento. Accesos y Supervisión se ignoran.'),
                __('Trabajadores: el formato de Formatos o la plantilla de empleados de Zentra. No pide cliente ni puesto. Si el archivo trae esas columnas, se aplican.'),
                __('También acepta csv o txt con las mismas columnas. Relación para revista no se sube aquí: es el formato de impresión FO-OP-03, con las columnas N°, NOMBRE PUESTO, FECHA (AA-MM-DD), NOMBRE DEL RESPONSABLE, No. CEDULA, CLASE ARMA, SERIAL No., YUGO, CALIBRE, CANTIDAD MUNICION, CANTIDAD PROVEEDORES, No. SALVOCONDUCTO, FECHA VENCIMIENTO SALVOCONDUCTO, OBSERVACIONES, ASEO DEL ARMA, FIRMA DEL TRABAJADOR e IMPRONTAS.'),
            ],
        ],
        [
            'n' => 'D',
            'title' => __('Proceso y resultado'),
            'where' => __('Lote'),
            'steps' => [
                __('Al subir, el sistema arma una vista previa. Cada fila queda como Crear, Actualizar, Sin cambios o Error.'),
                __('Si hay errores, Ejecutar queda bloqueado. Cancelar carga descarta el borrador. Ejecutar procesa el lote y muestra el avance.'),
                __('Cargar autenticación guarda las imágenes globales de porte y tenencia. Se ven en la ficha del arma según el tipo de permiso.'),
            ],
        ],
    ];
@endphp

<x-side-help
    :title="__('Cómo usar Cargas masivas')"
    :sub="__('Carga, validación, ejecución y formatos.')"
    :intro="__('Descargue el formato en Formatos, diligéncielo y súbalo aquí. El sistema valida antes de crear o actualizar.')"
    :sections="$helpSections"
/>
