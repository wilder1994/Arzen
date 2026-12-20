@php
    $helpSections = [
        [
            'n' => 'A',
            'title' => __('Para qué sirve'),
            'where' => __('Vista'),
            'steps' => [
                __('Aquí se descargan los documentos. Cargas masivas sube el archivo ya diligenciado de armas, clientes o trabajadores.'),
                __('Los formatos de carga que se descargan aquí son los mismos que Cargas masivas acepta al subir. Chalecos se descarga aquí y se sube en Subir chalecos.'),
            ],
        ],
        [
            'n' => 'B',
            'title' => __('Listado'),
            'where' => __('Búsqueda'),
            'steps' => [
                __('El buscador filtra por nombre o uso: revista, armas, clientes, trabajadores o chalecos.'),
                __('Descargar formato baja la plantilla. Relación para revista es de impresión: vacío o con datos.'),
            ],
        ],
        [
            'n' => 'C',
            'title' => __('Formatos de carga'),
            'where' => __('Plantillas'),
            'steps' => [
                __('Armas: TIPO DE ARMA, MARCA ARMA, No. SERIE, CALIBRE, CAPACIDAD, TIPO PERMISO, No. PERMISO y FECHA VENCIMIENTO SALVOCONDUCTO. Se sube en Cargas masivas.'),
                __('Clientes: nombre comercial y número de documento son obligatorios. Tipo de estructura es opcional. Accesos y Supervisión no van aquí. Se sube en Cargas masivas.'),
                __('Trabajadores: identificación, contacto, cargo, vinculación y seguridad social. No pide cliente ni puesto. Si el archivo trae esas columnas, Cargas masivas las aplica.'),
                __('Chalecos: la primera hoja se diligencia y la segunda explica las columnas. Se sube en Subir chalecos.'),
            ],
        ],
        [
            'n' => 'D',
            'title' => __('Relación para revista'),
            'where' => __('FO-OP-03'),
            'steps' => [
                __('Vacío trae la plantilla en blanco para imprimir. Relación para revista abre el selector con las mismas columnas del formato FO-OP-03, filtra y genera el Excel con las armas elegidas.'),
                __('Las columnas son N°, NOMBRE PUESTO, FECHA (AA-MM-DD), NOMBRE DEL RESPONSABLE, No. CEDULA, CLASE ARMA, SERIAL No., YUGO, CALIBRE, CANTIDAD MUNICION, CANTIDAD PROVEEDORES, No. SALVOCONDUCTO, FECHA VENCIMIENTO SALVOCONDUCTO, OBSERVACIONES, ASEO DEL ARMA, FIRMA DEL TRABAJADOR e IMPRONTAS.'),
                __('NOMBRE DEL RESPONSABLE y No. CEDULA salen del trabajador asignado. Si el puesto no tiene persona, esas columnas quedan vacías para firmar. NOMBRE PUESTO nunca queda vacío: puesto, o cliente más armero, o instalación o cliente.'),
                __('Antes de descargar elija la fecha del reporte y si el archivo sale con fecha o sin fecha. Cada hoja conserva 20 filas para impresión en carta horizontal. Este formato no se sube en Cargas masivas.'),
            ],
        ],
    ];
@endphp

<x-side-help
    :title="__('Cómo usar Formatos')"
    :sub="__('Descarga de plantillas y revista.')"
    :intro="__('Descargue aquí el formato, diligéncielo y súbalo en Cargas masivas. Relación para revista se imprime; no se carga.')"
    :sections="$helpSections"
/>
