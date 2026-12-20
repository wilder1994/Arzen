@php
    $helpSections = [
        [
            'n' => 'A',
            'title' => __('Para qué sirve'),
            'where' => __('Vista'),
            'steps' => [
                __('Una instalación es una sede del cliente. En el listado, Editar abre esa sede: el mapa, sus datos, sus puestos y las personas y armas de cada puesto.'),
                __('Las instalaciones se crean desde la ficha del cliente o desde Nueva instalación. Al registrar un cliente no se crea ninguna sede.'),
            ],
        ],
        [
            'n' => 'B',
            'title' => __('Puestos, personas y armas'),
            'where' => __('Ficha'),
            'steps' => [
                __('Arriba se lee la sede. Editar instalación abre el formulario del nombre y la ubicación en esta misma ficha, sin pasar por el cliente.'),
                __('El botón teal Agregar puesto pide solo el nombre. El puesto queda en esta instalación y toma su ubicación. Personas y armas se asignan después, en la tarjeta del puesto.'),
                __('En la tarjeta, Personas busca un trabajador por nombre o cédula y lo deja en ese puesto y en ese cliente. Armas busca por serie, permiso, tipo o calibre y solo muestra armas de este cliente. Cada columna tiene su propio Agregar y Quitar.'),
                __('Si la persona o el arma ya estaban en otro puesto, el sistema pide confirmar el traslado. El responsable que ya tenía el arma se conserva. El historial guarda la nota del cambio y los movimientos: alta, nombre, personas, armas, archivo y reactivación.'),
            ],
        ],
        [
            'n' => 'C',
            'title' => __('Campos'),
            'where' => __('Formulario'),
            'steps' => [
                __('Nombre: cómo se reconoce la sede, por ejemplo "Planta Yumbo" o "Sede norte".'),
                __('Código y notas: opcionales, para identificar la sede o dejar indicaciones.'),
                __('Es la misma ubicación del cliente: márquelo si la sede queda en la misma dirección del cliente. Si no, marque la ubicación en el mapa o escriba la dirección, el departamento y el municipio.'),
            ],
        ],
        [
            'n' => 'D',
            'title' => __('Archivar'),
            'where' => __('Listado y ficha'),
            'steps' => [
                __('Una instalación solo se archiva cuando no tiene puestos activos. Se puede archivar desde el listado o desde la tabla de la ficha del cliente. La fila queda marcada como archivada y el botón pasa a Reactivar.'),
                __('La instalación de la empresa propia no se archiva. Un puesto archivado sigue en la ficha: las personas y las armas quedan sin puesto, y el botón pasa a Reactivar.'),
            ],
        ],
    ];
@endphp

<x-side-help
    :title="__('Cómo usar Instalaciones')"
    :sub="__('Listado, sede, puestos y archivo.')"
    :intro="__('Busque una instalación, ábrala o cree una nueva. Las sedes se agregan al cliente cuando hace falta.')"
    :sections="$helpSections"
/>
