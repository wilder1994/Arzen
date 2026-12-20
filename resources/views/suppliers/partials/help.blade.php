@php
    $helpSections = [
        [
            'n' => 'A',
            'title' => __('Para qué sirve'),
            'where' => __('Vista'),
            'steps' => [
                __('Aquí se registran armeros y demás proveedores. El armero se asigna a los responsables que pueden enviarle armas.'),
                __('Ver abre la ficha: datos, responsables y movimientos. Un armero necesita ubicación en el mapa.'),
            ],
        ],
        [
            'n' => 'B',
            'title' => __('Listado'),
            'where' => __('Búsqueda'),
            'steps' => [
                __('El buscador filtra por nombre, NIT, contacto o correo.'),
                __('Nuevo proveedor abre el alta. En la ficha, Editar cambia los datos; Archivar lo deja en el listado; Eliminar solo aplica si aún no tiene movimientos.'),
            ],
        ],
        [
            'n' => 'C',
            'title' => __('Ficha y movimientos'),
            'where' => __('Ficha'),
            'steps' => [
                __('La ficha muestra contacto, teléfono, correo, dirección y responsables.'),
                __('Registrar movimiento anota un envío o una recepción. Puede ligarse a un arma y pide una descripción.'),
                __('Si el movimiento es recibido y trae arma, el sistema registra la entrega desde ese proveedor.'),
            ],
        ],
        [
            'n' => 'D',
            'title' => __('Formulario'),
            'where' => __('Alta y edición'),
            'steps' => [
                __('Tipo: Armero u Otro. Nombre es obligatorio. NIT, contacto, teléfono y correo son opcionales.'),
                __('Marque la ubicación en el mapa o escriba la dirección. Un armero no se guarda sin pin.'),
                __('Marque los responsables de plataforma que pueden usar este proveedor.'),
            ],
        ],
    ];
@endphp

<x-side-help
    :title="__('Cómo usar Proveedores')"
    :sub="__('Listado, ficha, movimientos y archivo.')"
    :intro="__('Busque un proveedor, abra su ficha o cree uno nuevo. El armero queda disponible para envíos de armas.')"
    :sections="$helpSections"
/>
