@php
    $helpSections = [
        [
            'n' => 'A',
            'title' => __('Revisar transferencias'),
            'where' => __('Lista principal'),
            'steps' => [
                __('Las cifras de arriba cuentan las transferencias por estado: pendientes, aceptadas, rechazadas y canceladas.'),
                __('Cambie de estado con los botones de la barra y busque por serie, código o cliente de origen o destino.'),
                __('En Pendientes, la lista se divide en "Esperan tu respuesta" (usted debe aceptarlas o rechazarlas) y "En curso" (esperan al destinatario).'),
            ],
        ],
        [
            'n' => 'B',
            'title' => __('Enviar armas'),
            'where' => __('Botón Enviar'),
            'steps' => [
                __('Marque las armas, elija al destinatario y, si lo desea, incluya munición y proveedores.'),
                __('Revisar munición permite enviar solo una parte; lo que no se envía queda en la caja de origen.'),
                __('También puede enviar munición o proveedores de una caja sin arma.'),
                __('Antes de enviar, el sistema muestra un resumen para confirmar.'),
            ],
            'tip' => __('El cliente y el puesto o trabajador de destino los asigna quien acepta. La munición o proveedores de caja solo se aceptan si el destinatario tiene un armerillo.'),
        ],
        [
            'n' => 'C',
            'title' => __('Aceptar, rechazar o cancelar'),
            'where' => __('Acciones de cada fila'),
            'steps' => [
                __('Aceptar abre la asignación del destino: cliente, puesto y trabajador. Si el puesto es un armerillo, la munición entra en esa caja.'),
                __('Si la transferencia es de munición o proveedores de caja (marcada «Requiere armerillo»), debe elegir el armerillo de destino: no pueden quedar en un puesto común.'),
                __('Si el cliente no tiene armerillos, el modal lo avisa: cree primero un armerillo en Clientes e instalaciones y vuelva a aceptar.'),
                __('Rechazar devuelve al origen la munición y los cargadores reservados.'),
                __('Cancelar lo puede hacer quien envió o quien recibe mientras siga pendiente.'),
                __('Las transferencias para mantenimiento se aceptan con un solo clic.'),
            ],
        ],
        [
            'n' => 'D',
            'title' => __('Historial'),
            'where' => __('Botón Historial'),
            'steps' => [
                __('Muestra todas las transferencias en las que participa, de la más reciente a la más antigua.'),
                __('Filtre por estado y use Cargar más para ver registros anteriores.'),
            ],
        ],
    ];
@endphp

<x-side-help
    :title="__('Ayuda de Transferencias')"
    :sub="__('Enviar y recibir armas entre responsables')"
    :intro="__('Aquí se envían armas, munición y proveedores a otro responsable, y se aceptan o rechazan las que le envían a usted.')"
    :sections="$helpSections"
/>
