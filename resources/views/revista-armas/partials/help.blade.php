@php
    $helpSections = [
        [
            'n' => 'A',
            'title' => __('Armas: aceptar fotos'),
            'where' => __('Pestaña Armas'),
            'steps' => [
                __('Busque por serie, marca, cliente, puesto o trabajador y filtre por estado, usuario de campo e impronta.'),
                __('Marque una o varias armas en la lista. El filtro no borra las ya seleccionadas en la página actual; use Seleccionar todas para marcar las visibles.'),
                __('Marque una o varias armas y use Enviar a campo para asignarlas a un usuario de campo. Si aún no hay usuario de campo, créelo en Usuarios.'),
                __('En el modal de envío puede marcar varias armas. El filtro por serie, marca, cliente, puesto o trabajador no borra las ya seleccionadas.'),
                __('Revisar abre las fotos que subió el campo: acepte o rechace cada arma. También puede marcar varias y usar Aceptar fotos.'),
                __('Aceptar solo actualiza las imágenes de la ficha del arma y marca la impronta. No genera informe.'),
                __('Si en una aceptación masiva hay armas ya aceptadas, el sistema avisa cuántas se aceptarán y cuántas ya estaban aceptadas, y usted decide continuar o cancelar.'),
                __('Excel vacío descarga la relación para revista FO-OP-03 sin armas. Excel con datos usa las armas marcadas o, si no hay ninguna, todas las del filtro actual.'),
                __('Antes de descargar, Excel con datos abre la relación para revista con las mismas columnas del formato: N°, NOMBRE PUESTO, FECHA (AA-MM-DD), NOMBRE DEL RESPONSABLE, No. CEDULA, CLASE ARMA, SERIAL No., YUGO, CALIBRE, CANTIDAD MUNICION, CANTIDAD PROVEEDORES, No. SALVOCONDUCTO, FECHA VENCIMIENTO SALVOCONDUCTO, OBSERVACIONES, ASEO DEL ARMA, FIRMA DEL TRABAJADOR e IMPRONTAS. Elija la fecha del reporte y si el archivo sale con fecha o sin fecha; luego confirme o cancele.'),
                __('En NOMBRE PUESTO: si hay puesto, va el nombre del puesto; si el arma está en armero, va el nombre del cliente más armero; si no hay puesto, va la instalación o el cliente. NOMBRE DEL RESPONSABLE y No. CEDULA salen del trabajador asignado. Si hay puesto sin persona, esas columnas quedan vacías para firmar. NOMBRE PUESTO nunca queda vacío.'),
            ],
            'tip' => __('Las fotos aceptadas siguen visibles para usted y para el usuario de campo, pero él ya no puede cambiarlas. Solo puede cambiar fotos antes de que las acepten.'),
        ],
        [
            'n' => 'B',
            'title' => __('Generar informe'),
            'where' => __('Pestaña Armas'),
            'steps' => [
                __('El informe es una acción aparte: marque en la lista las armas que ya tienen las fotos aceptadas y pulse Generar informe, en el momento que quiera.'),
                __('Si alguna arma ya está en un informe del mismo periodo, el sistema pregunta si crea otro informe o reemplaza el existente (el reemplazado se elimina y sus armas pasan al nuevo).'),
                __('Descargue el informe en PDF o Word desde la pestaña Informes.'),
            ],
        ],
        [
            'n' => 'C',
            'title' => __('Informes'),
            'where' => __('Pestaña Informes'),
            'steps' => [
                __('Historial de los informes generados: periodo, usuario de campo, quién lo generó y cuántas armas incluye.'),
                __('Descargue cada informe en PDF o Word (cuatro armas por hoja, cinco fotos en fila).'),
                __('Solo el administrador puede eliminar un informe (por ejemplo, si se generó por error). Eliminarlo no revierte las fotos ni la impronta ya aceptadas.'),
            ],
        ],
        [
            'n' => 'D',
            'title' => __('Revistas recibidas y cumplimiento'),
            'where' => __('Pestañas Revistas recibidas y Cumplimiento'),
            'steps' => [
                __('Registre el PDF de la revista que entregó cada usuario de campo en su periodo. Subir el PDF no marca la impronta.'),
                __('Cumplimiento muestra, por usuario de campo y por puesto, cuántas armas tienen las fotos aceptadas en el periodo y permite descargar el Excel.'),
            ],
        ],
        [
            'n' => 'E',
            'title' => __('Periodos, avisos y limpieza de fotos'),
            'where' => __('Usuarios y correo'),
            'steps' => [
                __('Cada usuario de campo se programa en Usuarios: cada cuántos meses se habilita y del día X al día Y. Al habilitarse, el responsable y el usuario de campo reciben un correo.'),
                __('Las fotos de campo solo se limpian cuando inicia el siguiente periodo. Las fotos oficiales de la ficha del arma no se borran.'),
                __('Durante los 5 días previos, si quedan fotos pendientes por aceptar, el responsable recibe un correo diario con las armas pendientes y la fecha en que se limpiarán.'),
            ],
            'tip' => __('Acepte las fotos pendientes antes de que inicie el nuevo periodo para no perderlas.'),
        ],
    ];
@endphp

<x-side-help
    :title="__('Cómo usar Revista armas')"
    :sub="__('Aceptar fotos, generar informes y periodos.')"
    :sections="$helpSections"
/>