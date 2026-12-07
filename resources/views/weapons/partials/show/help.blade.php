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
                __('Puede elegir puesto, trabajador o ambos, más fecha de entrega y observaciones.'),
                __('Munición y Proveedores abren su selección; el resumen queda a la derecha del botón.'),
                __('Asignar crea la asignación; Reemplazar la sustituye; Retirar asignación la quita.'),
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

<div
    class="wd-help pf"
    x-data="{ open: false }"
    x-effect="document.documentElement.classList.toggle('wd-help-on', open)"
    x-on:keydown.escape.window="open = false"
>
    <button
        type="button"
        class="wd-help__tab"
        x-on:click="open = ! open"
        x-bind:aria-expanded="open.toString()"
        aria-controls="wd-help-panel"
    >
        <svg width="7" height="10" viewBox="0 0 7 10" aria-hidden="true">
            <path x-bind:d="open ? 'm1.5 1 4 4-4 4' : 'm5.5 1-4 4 4 4'" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
        <span class="wd-help__tab-text">{{ __('Ayuda') }}</span>
    </button>

    <aside id="wd-help-panel" class="wd-help__panel" x-show="open" x-cloak x-transition.opacity.duration.150ms role="dialog" aria-label="{{ __('Cómo usar la ficha del arma') }}">
        <header class="wd-help__head">
            <div>
                <p class="wd-help__title">{{ __('Cómo usar la ficha del arma') }}</p>
                <p class="wd-help__sub">{{ __('Los números coinciden con las marcas azules de la pantalla.') }}</p>
            </div>
            <button type="button" class="wd-btn wd-btn--sm" x-on:click="open = false">{{ __('Cerrar') }}</button>
        </header>

        <div class="wd-help__body">
            <div class="wd-help__intro">
                <p class="wd-band__label">{{ __('En una mirada') }}</p>
                <p>{{ __('Izquierda: datos, historial y documentos. Derecha: operación (destino, custodia, asignación interna). Abajo: fotos.') }}</p>
            </div>

            @foreach ($helpSections as $section)
                <section class="wd-help__section">
                    <div class="wd-help__section-head">
                        <span class="wd-help__n {{ ctype_digit($section['n']) ? 'wd-help__n--mark' : '' }}">{{ $section['n'] }}</span>
                        <span class="wd-help__section-title">{{ $section['title'] }}</span>
                        <span class="pf-tag">{{ $section['where'] }}</span>
                    </div>
                    <ul>
                        @foreach ($section['steps'] as $step)
                            <li>{{ $step }}</li>
                        @endforeach
                    </ul>
                    @if (! empty($section['tip']))
                        <p class="wd-help__tip">{{ $section['tip'] }}</p>
                    @endif
                </section>
            @endforeach
        </div>
    </aside>
</div>
