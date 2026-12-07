@php
    $helpSections = [
        [
            'n' => 'A',
            'title' => __('Armas'),
            'where' => __('Pestaña Armas'),
            'steps' => [
                __('Busque por serie, marca, cliente, puesto o trabajador y filtre por estado, usuario de campo e impronta.'),
                __('Marque armas y use Enviar a campo para asignarlas a un usuario de campo.'),
                __('Revisar abre las fotos que subió el campo: acepte o rechace cada arma, o marque varias y use Aceptar fotos y generar informe.'),
                __('Excel vacío y Excel con datos descargan el formato FO-OP-03 (con datos: la selección o el filtro actual).'),
            ],
            'tip' => __('Aceptar marca la impronta y genera un informe en PDF y Word con membrete.'),
        ],
        [
            'n' => 'B',
            'title' => __('Revistas recibidas'),
            'where' => __('Pestaña Revistas recibidas'),
            'steps' => [
                __('Registre el PDF de la revista que entregó cada usuario de campo en su periodo.'),
                __('La lista de chequeo muestra quién ya entregó, quién está pendiente y a quién no le toca en ese periodo.'),
                __('Subir el PDF no marca la impronta.'),
            ],
        ],
        [
            'n' => 'C',
            'title' => __('Informes'),
            'where' => __('Pestaña Informes'),
            'steps' => [
                __('Historial de los informes generados al aceptar fotos: periodo, usuario de campo, quién aceptó y cuántas armas incluye.'),
                __('Descargue cada informe en PDF o Word (cuatro armas por hoja, cinco fotos en fila).'),
            ],
        ],
        [
            'n' => 'D',
            'title' => __('Programador del usuario de campo'),
            'where' => __('Usuarios'),
            'steps' => [
                __('Cada usuario de campo se programa en Usuarios: cada cuántos meses se habilita y del día X al día Y.'),
                __('Al habilitarse el periodo, el responsable y el usuario de campo reciben un correo con el rango de fechas y las credenciales; si se amplía el rango, se reenvía el aviso.'),
            ],
        ],
    ];
@endphp

<x-side-help
    :title="__('Cómo usar Revista armas')"
    :sub="__('Armas, revistas recibidas e informes.')"
    :sections="$helpSections"
/>