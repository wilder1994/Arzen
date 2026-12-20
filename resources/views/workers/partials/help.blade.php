@php
    $helpSections = [
        [
            'n' => 'A',
            'title' => __('Para qué sirve'),
            'where' => __('Vista'),
            'steps' => [
                __('Aquí se registra la ficha del personal: identificación, contacto, cargo, vinculación y seguridad social.'),
                __('El trabajador puede quedar sin cliente. El puesto y el cliente se asignan después, desde la instalación o desde el arma.'),
            ],
        ],
        [
            'n' => 'B',
            'title' => __('Listado'),
            'where' => __('Búsqueda'),
            'steps' => [
                __('El buscador filtra por nombre o cédula. Filtros acota por cliente, cargo, responsable y estado.'),
                __('Historial abre los cambios de esa ficha. Editar abre el formulario. Archivar deja al trabajador fuera de operación; Reactivar lo vuelve a activar.'),
            ],
        ],
        [
            'n' => 'C',
            'title' => __('Identificación'),
            'where' => __('Ficha'),
            'steps' => [
                __('Tipo y número de documento: cédula, cédula de extranjería, pasaporte o PPT. Con el número se reconoce al trabajador en las cargas masivas.'),
                __('Lugar de nacimiento y de expedición: primero el departamento y después la ciudad de ese departamento.'),
                __('Nacionalidad queda en Colombiana. Puede cambiarla si el trabajador es de otro país.'),
            ],
        ],
        [
            'n' => 'D',
            'title' => __('Vinculación y armas'),
            'where' => __('Ficha'),
            'steps' => [
                __('Cargo se elige del catálogo de Ajustes → Cargos, el mismo para usuarios y trabajadores.'),
                __('Tipo de vinculación y tipo de contrato se administran en Ajustes. Si una carga trae uno que no existe, el sistema lo crea.'),
                __('Un arma se puede asignar directamente al trabajador, por ejemplo a un escolta, desde la ficha del arma, en Asignación interna. También se le puede poner en un puesto desde la instalación.'),
                __('Al editar, la nota del cambio es obligatoria y queda en el historial.'),
            ],
        ],
    ];
@endphp

<x-side-help
    :title="__('Cómo usar Trabajadores')"
    :sub="__('Listado, ficha, vinculación y archivo.')"
    :intro="__('Busque un trabajador, revise su ficha o cree uno nuevo. El puesto se asigna después, si hace falta.')"
    :sections="$helpSections"
/>
