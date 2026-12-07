<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ __('Informe de revista de armamento') }}</title>
    <style>
        @page { margin: 128px 36px 92px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9pt; color: #000; line-height: 1.25; }
        .branding-top, .branding-bottom { position: absolute; left: 0; right: 0; }
        .branding-top { top: -116px; }
        .branding-bottom { bottom: -125pt; }
        .branding-top img, .branding-bottom img { max-width: 100%; height: auto; }
        .heading { font-size: 12pt; font-weight: bold; text-transform: uppercase; margin: 0 0 2px; }
        .meta { font-size: 8pt; color: #444; margin: 0 0 8px; }
        .page { position: relative; height: 540pt; page-break-after: always; }
        .page:last-child { page-break-after: auto; }
        .weapon { margin-bottom: 10px; page-break-inside: avoid; }
        .weapon-who { font-weight: bold; font-size: 9pt; margin: 0; }
        .weapon-detail { font-size: 8pt; color: #444; margin: 0 0 3px; }
        table.photos { width: 100%; border-collapse: separate; border-spacing: 3px 0; table-layout: fixed; }
        table.photos td { width: 20%; text-align: center; vertical-align: top; padding: 0; }
        table.photos img { width: 100%; height: 100px; display: block; }
        .blank { height: 100px; border: 1px solid #bbb; color: #777; font-size: 7pt; line-height: 100px; }
        .label { font-size: 7pt; padding-top: 2px; text-align: center; }
    </style>
</head>
<body>
    @forelse ($pages as $pageIndex => $page)
        <div class="page">
            @include('revista-armas.partials.report-pdf-branding', ['branding' => $brandings[$pageIndex] ?? []])
            @if ($pageIndex === 0)
                <p class="heading">{{ __('Revista de armamento') }} — {{ $periodLabel }}</p>
                <p class="meta">
                    @if ($fieldUser){{ __('Usuario de campo') }}: {{ $fieldUser->name }} · @endif
                    {{ __('Fecha') }}: {{ $generatedAt->format('d/m/Y') }} · {{ __('Armas') }}: {{ $count }}
                </p>
            @endif

            @foreach ($page as $row)
                <div class="weapon">
                    <p class="weapon-who">{{ __('Puesto') }}: {{ $row['post'] ?: '—' }} &nbsp;|&nbsp; {{ __('Trabajador') }}: {{ $row['worker'] ?: '—' }}</p>
                    <p class="weapon-detail">{{ collect([$row['title'], $row['detail'], $row['client']])->filter()->implode(' · ') }}</p>
                    <table class="photos">
                        <tr>
                            @foreach ($row['photos'] as $photo)
                                <td>
                                    @if ($photo['src'])
                                        <img src="{{ $photo['src'] }}" alt="{{ $photo['label'] }}">
                                    @else
                                        <div class="blank">{{ __('Sin foto') }}</div>
                                    @endif
                                    <div class="label">{{ $photo['label'] }}</div>
                                </td>
                            @endforeach
                        </tr>
                    </table>
                </div>
            @endforeach
        </div>
    @empty
        @include('revista-armas.partials.report-pdf-branding', ['branding' => $brandings[0] ?? []])
        <p class="heading">{{ __('Revista de armamento') }} — {{ $periodLabel }}</p>
    @endforelse
</body>
</html>
