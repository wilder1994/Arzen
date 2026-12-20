@php
    $helpSections = [
        [
            'n' => 'A',
            'title' => __('Para qué sirve'),
            'where' => __('Vista'),
            'steps' => [
                __('Aquí se registran los datos de su empresa. El sistema los usa para generar las cartas de revalidación de permisos, mostrar su logo y numerar las armas nuevas.'),
                __('Nada se aplica hasta que haga clic en Guardar cambios.'),
            ],
        ],
        [
            'n' => 'B',
            'title' => __('Empresa'),
            'where' => __('Primer bloque'),
            'steps' => [
                __('Razón social y NIT: nombre legal y NIT tal como aparecen en el RUT. Salen en el texto de la carta de revalidación. Son obligatorios para generar cartas.'),
                __('Teléfono, correo y sitio web: datos de contacto. Son opcionales y quedan guardados como referencia.'),
                __('Prefijo de códigos internos: cada arma nueva recibe un código con este prefijo y un consecutivo, por ejemplo ARM-0001. Admite hasta 10 caracteres: letras, números, guion, guion bajo y punto. Cambiarlo no modifica los códigos que ya tienen las armas.'),
            ],
        ],
        [
            'n' => 'C',
            'title' => __('Ubicación'),
            'where' => __('Sede principal'),
            'steps' => [
                __('Es la sede principal de la empresa. Su empresa también funciona como un cliente más del sistema: con esta ubicación se crea su instalación principal, donde quedan su armerillo, sus puestos y sus trabajadores.'),
                __('Haga clic en el ícono de mapa junto a la dirección para marcar el punto exacto, o escriba la dirección, el departamento y el municipio y el sistema calcula la ubicación.'),
                __('Debajo de los campos se ven las coordenadas guardadas.'),
                __('Ciudad para la carta: se llena sola con el municipio elegido y se puede editar, por ejemplo para escribir "Santiago de Cali". Sale en la fecha de las cartas de revalidación y es obligatoria para generarlas.'),
            ],
        ],
        [
            'n' => 'D',
            'title' => __('Representante legal'),
            'where' => __('Firma de la carta'),
            'steps' => [
                __('Nombre completo, cédula y ciudad de expedición de quien firma la carta de revalidación. Los tres datos son obligatorios para generar cartas.'),
            ],
        ],
        [
            'n' => 'E',
            'title' => __('Persona autorizada para trámites'),
            'where' => __('Opcional'),
            'steps' => [
                __('Complétela solo si los trámites ante la autoridad los hace otra persona: la carta la autoriza a ella.'),
                __('Si escribe el nombre, también debe escribir la cédula y la ciudad de expedición. Si deja la sección vacía, la carta autoriza al representante legal.'),
            ],
        ],
        [
            'n' => 'F',
            'title' => __('Logo y membrete'),
            'where' => __('Marca blanca'),
            'steps' => [
                __('La marca blanca permite usar el logo y el membrete propios. Si no está incluida en la licencia, el sistema usa el branding de Arzen. Para habilitarla, comuníquese con el administrador.'),
                __('Logo: PNG, JPG o WEBP de hasta 2 MB. Se muestra en el menú lateral, el inicio de sesión y la revista mensual.'),
                __('Para cargarlo, haga clic en el recuadro, arrastre la imagen o péguela con Ctrl+V. Marque Quitar logo y guarde para volver al logo de Arzen.'),
                __('Membrete: archivo Word (.docx) de hasta 10 MB. El encabezado y el pie de ese Word se copian en cada página de la revalidación.'),
                __('Arme el membrete en el encabezado de Word y el pie en el pie de página. Después de guardar, el recuadro muestra lo que el sistema encontró en el Word.'),
            ],
        ],
        [
            'n' => 'G',
            'title' => __('Problemas frecuentes'),
            'where' => __('Avisos'),
            'steps' => [
                __('Si aparece un aviso amarillo con datos faltantes, las cartas no se pueden generar hasta completarlos. Llénelos y guarde.'),
                __('Si el Word no tiene una imagen en el encabezado, el membrete está en el cuerpo o como texto. Muévalo al encabezado como imagen y vuelva a cargarlo.'),
                __('Si el prefijo no se guarda, revise que no tenga espacios ni caracteres especiales y que no pase de 10 caracteres.'),
            ],
        ],
    ];
@endphp

<x-side-help
    :title="__('Cómo usar Datos de la empresa')"
    :sub="__('Empresa, ubicación, representante, logo y membrete.')"
    :intro="__('Complete los datos, revise la ubicación y guarde. Las cartas de revalidación usan esta información.')"
    :sections="$helpSections"
/>
