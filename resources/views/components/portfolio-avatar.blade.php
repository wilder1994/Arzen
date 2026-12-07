@props([
    'name',
    'size' => 'md',
])

@php
    $initials = collect(preg_split('/\s+/', trim((string) $name)) ?: [])
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

<span {{ $attributes->class(['pf-avatar', 'pf-avatar--lg' => $size === 'lg']) }} aria-hidden="true">{{ $initials }}</span>
