@php
    $helpSections = [
        [
            'n' => 'A',
            'title' => __('Cabecera y avisos'),
            'where' => __('Parte superior'),
            'steps' => [
                __('Muestra el código del arma. Use Editar para modificar sus datos o Volver para regresar al listado.'),
                __('Si aparece un aviso de transferencia pendiente, resuélvala antes de usar custodia o cambiar el destino.'),
            ],
        ],
        [
            'n' => 'B',
            'title' => __('Datos del arma'),
            'where' => __('Columna izquierda'),
            'steps' => [
                __('Consulte tipo, calibre, marca, serie, permiso y titular.'),
                __('Es solo lectura: para cambiar algo use Editar.'),
            ],
        ],
        [
            'n' => 'C',
            'title' => __('Notas'),
            'where' => __('Columna izquierda'),
            'steps' => [
                __('Historial de cambios y mensajes del arma, del más reciente al más antiguo.'),
                __('El recuadro tiene scroll propio: deslice dentro para ver los registros anteriores.'),
            ],
        ],
        [
            'n' => '1',
            'title' => __('Documentos'),
            'where' => __('Columna izquierda'),
            'steps' => [
                __('Para cargar uno: Seleccionar archivo, vencimiento, estado y observaciones; luego Subir.'),
                __('La tabla muestra dos filas y el resto con scroll; las filas en proceso o vencidas van resaltadas.'),
            ],
            'tip' => __('Las novedades no van aquí: tienen su propio módulo.'),
        ],
        [
            'n' => '2',
            'title' => __('Destino operativo'),
            'where' => __('Columna derecha'),
            'steps' => [
                __('Elija el cliente: el responsable del nuevo destino se completa solo.'),
                __('Si el cliente no tiene responsable, aparece un aviso y no se puede guardar.'),
                __('Escriba observaciones si hace falta y pulse Actualizar destino.'),
            ],
        ],
        [
            'n' => '3',
            'title' => __('Custodia y taller'),
            'where' => __('Columna derecha'),
            'steps' => [
                __('Enviar a mi armerillo: elija el armerillo y pulse Armerillo.'),
                __('Para mantenimiento: el armerillo es opcional; si requiere aceptación, queda pendiente en Mi empresa.'),
                __('Enviar a armero: elija armero, describa lo que envía (hasta 1000 caracteres) y pulse Enviar a armero.'),
            ],
            'tip' => __('Solo aparece con permiso de custodia y sin transferencia pendiente.'),
        ],
        [
            'n' => '4',
            'title' => __('Asignación interna'),
            'where' => __('Columna derecha'),
            'steps' => [
                __('La asignación actual muestra destino y material en dos filas compactas.'),
                __('Devolver, dar de baja y cambiar lote abren un modal del sistema con filas, cantidades y confirmación.'),
                __('Al devolver o retirar, elija el armerillo destino con el buscador según sus permisos.'),
            ],
        ],
        [
            'n' => '5',
            'title' => __('Fotos'),
            'where' => __('Franja inferior'),
            'steps' => [
                __('Fotos del arma, permiso y referencia. Con Editar puede cargar, reemplazar o eliminar cada una.'),
                __('Las fotos pendientes aparecen con borde punteado.'),
            ],
        ],
    ];
@endphp

<x-side-help
    :title="__('Cómo usar la ficha del arma')"
    :sub="__('Los números coinciden con las marcas azules de la pantalla.')"
    :intro="__('Izquierda: datos, historial y documentos. Derecha: operación (destino, custodia, asignación interna). Abajo: fotos.')"
    :sections="$helpSections"
    :marks="true"
/>