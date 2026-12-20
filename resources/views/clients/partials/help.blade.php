@php
    $helpSections = [
        [
            'n' => 'A',
            'title' => __('Para qué sirve'),
            'where' => __('Vista'),
            'steps' => [
                __('Aquí se registran los clientes a los que su empresa presta servicio. Las instalaciones se agregan después, de forma opcional; cada instalación tiene puestos; y los trabajadores del cliente se asignan a esos puestos.'),
                __('Su propia empresa aparece como un cliente más. Sus datos se editan en Mi empresa. Un cliente se archiva cuando no tiene instalaciones activas ni armas asignadas. La fila queda en el listado y se puede reactivar. La empresa propia no se archiva.'),
            ],
        ],
        [
            'n' => 'B',
            'title' => __('Listado'),
            'where' => __('Búsqueda'),
            'steps' => [
                __('El buscador filtra por nombre, razón social, NIT, contacto, correo, ciudad o departamento.'),
                __('Ver abre la ficha del cliente. El pin de ubicación muestra el mapa de la sede.'),
            ],
        ],
        [
            'n' => 'C',
            'title' => __('Datos básicos'),
            'where' => __('Ficha'),
            'steps' => [
                __('Tipo de cliente: persona jurídica (empresa) o persona natural.'),
                __('El nombre comercial es el que se ve en listados, mapa y reportes. La razón social es el nombre legal del RUT; si se deja vacía se usa el nombre comercial.'),
                __('NIT para empresas o el documento de la persona natural. Usa los mismos códigos que Zentra (NIT, CC, CE, PA, PPT).'),
                __('Correo, teléfono, contacto y representante: datos de contacto del cliente y de su representante legal. Son opcionales.'),
            ],
        ],
        [
            'n' => 'D',
            'title' => __('Ubicación'),
            'where' => __('Sede'),
            'steps' => [
                __('Departamento y municipio son obligatorios.'),
                __('Use el ícono de mapa junto a la dirección para marcar el punto exacto, o escriba la dirección y el sistema calcula la ubicación.'),
                __('La ubicación queda en la ficha del cliente. Las instalaciones se crean después, de forma opcional, y se editan en su propia ficha.'),
            ],
        ],
        [
            'n' => 'E',
            'title' => __('Instalaciones'),
            'where' => __('Sedes'),
            'steps' => [
                __('Al guardar el cliente no se crea ninguna instalación. Use "Nueva instalación" cuando el cliente tenga una sede.'),
                __('Puede usar la misma ubicación del cliente o marcar otra en el mapa. Cambiar el nombre o la ubicación del cliente no reescribe la instalación.'),
                __('En la tabla de la ficha, Editar abre la instalación. Agregar puesto abre el alta del puesto. Archivar quita la sede si no tiene puestos activos; también aplica a la instalación que ya existía. Restaurar la reactiva.'),
                __('La instalación de la empresa propia no se archiva desde aquí.'),
            ],
        ],
        [
            'n' => 'F',
            'title' => __('Tipo de estructura y carga masiva'),
            'where' => __('Opcional'),
            'steps' => [
                __('El tipo de estructura es opcional. La lista se administra en Ajustes → Tipos de estructura. En la carga, si el archivo trae un tipo que no existe, se crea.'),
                __('El formato se descarga en Formatos. Accesos y Supervisión no van en la plantilla; si un archivo los trae, se ignoran. Con dirección, ciudad y departamento el sistema busca el pin. Si no lo encuentra, la ubicación queda pendiente.'),
            ],
        ],
    ];
@endphp

<x-side-help
    :title="__('Cómo usar Clientes')"
    :sub="__('Listado, ficha, ubicación e instalaciones.')"
    :intro="__('Busque un cliente, revise su ficha o cree uno nuevo. Las instalaciones se agregan después, si hace falta.')"
    :sections="$helpSections"
/>
