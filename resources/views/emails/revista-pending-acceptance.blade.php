<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Fotos pendientes por aceptar') }}</title>
</head>
<body style="font-family: system-ui, -apple-system, Segoe UI, sans-serif; line-height: 1.5; color: #111827;">
    <p>{{ __('Hola :name,', ['name' => $recipientName]) }}</p>

    <p>{{ trans_choice(
        '{1} Tiene 1 arma pendiente por aceptar las imágenes de la revista del periodo :period (usuario de campo: :field):|[2,*] Tiene :count armas pendientes por aceptar las imágenes de la revista del periodo :period (usuario de campo: :field):',
        count($serials),
        ['count' => count($serials), 'period' => $periodLabel, 'field' => $fieldUserName]
    ) }}</p>

    <ul style="padding-left: 1.25rem;">
        @foreach ($serials as $serial)
            <li>{{ $serial }}</li>
        @endforeach
    </ul>

    <p><strong>{{ __('Acéptelas: el sistema las limpiará al iniciar el nuevo periodo, el día :date.', ['date' => $cleanupOn]) }}</strong></p>
    <p><a href="{{ $reviewUrl }}">{{ __('Ir a Revista armas') }}</a></p>

    <p style="margin-top: 1.5rem; color: #6b7280; font-size: 0.875rem;">{{ __('Recibirá este aviso una vez al día durante los 5 días previos al nuevo periodo, mientras queden armas pendientes.') }}</p>
</body>
</html>