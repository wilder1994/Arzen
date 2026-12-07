<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Revista de armas') }}</title>
</head>
<body style="font-family: system-ui, -apple-system, Segoe UI, sans-serif; line-height: 1.5; color: #111827;">
    <p>{{ __('Hola :name,', ['name' => $recipientName]) }}</p>

    @if ($extension)
        <p>{{ __('Se amplió el acceso para subir las fotos de la revista de armas. El nuevo rango de fechas es del :start al :end.', ['start' => $startsOn, 'end' => $endsOn]) }}</p>
    @else
        <p>{{ __('Se habilitó el acceso para subir las fotos de la revista de armas, del :start al :end.', ['start' => $startsOn, 'end' => $endsOn]) }}</p>
    @endif

    @unless ($forFieldUser)
        <p>{{ __('Usuario de campo a cargo: :name.', ['name' => $fieldUserName]) }}</p>
    @endunless

    <ul style="padding-left: 1.25rem;">
        <li><strong>{{ __('Enlace') }}:</strong> <a href="{{ $loginUrl }}">{{ $loginUrl }}</a></li>
        <li><strong>{{ __('Usuario (correo electrónico)') }}:</strong> {{ $loginEmail }}</li>
        <li><strong>{{ __('Contraseña') }}:</strong> {{ $password ?? __('la contraseña vigente de la cuenta (solicítela al administrador si no la recuerda)') }}</li>
    </ul>

    <p>{{ __('Fuera de este rango el ingreso permanece cerrado.') }}</p>
    <p style="margin-top: 1.5rem; color: #6b7280; font-size: 0.875rem;">{{ __('Si no esperaba este mensaje, ignore el correo y contacte al administrador.') }}</p>
</body>
</html>
