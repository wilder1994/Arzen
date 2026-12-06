@props(['label'])

<div {{ $attributes->class(['min-w-0']) }}>
    <div class="sj-weapon-detail-field-label">{{ $label }}</div>
    <div class="sj-weapon-detail-field">
        {{ $slot }}
    </div>
</div>
