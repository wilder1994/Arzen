@php
    if (! $weapon->relationLoaded('histories')) {
        $weapon->load([
            'histories' => fn ($query) => $query->orderByDesc('created_at')->orderByDesc('id'),
            'histories.user',
        ]);
    }
    $historyEntries = $weapon->histories;
    $kindLabels = \App\Models\WeaponHistory::kindLabels();
    $kindTones = [
        'created' => 'neutral',
        'note' => 'info',
        'update' => 'neutral',
        'destination' => 'violet',
        'internal' => 'warn',
        'incident' => 'danger',
        'transfer' => 'warn',
        'document' => 'ok',
        'photos' => 'info',
    ];
@endphp

<div class="wd-notes" tabindex="0" aria-label="{{ __('Historial de notas') }}">
    @forelse ($historyEntries as $entry)
        <article class="wd-note-row">
            <span class="wd-note-row__kind">
                <span class="wd-tag wd-tag--{{ $kindTones[$entry->kind] ?? 'neutral' }}">{{ $kindLabels[$entry->kind] ?? $entry->kind }}</span>
            </span>
            <div class="wd-note-row__main">
                <div class="wd-note-row__body">{{ $entry->body }}</div>
                @if ($entry->user)
                    <span class="wd-note-row__user">{{ $entry->user->name }}</span>
                @endif
            </div>
            <time class="wd-note-row__time pf-num" datetime="{{ $entry->created_at->toIso8601String() }}">
                {{ $entry->created_at->format('d/m/Y H:i') }}
            </time>
        </article>
    @empty
        @if ($weapon->notes)
            <article class="wd-note-row">
                <span class="wd-note-row__kind"><span class="wd-tag wd-tag--neutral">{{ __('Nota heredada') }}</span></span>
                <div class="wd-note-row__main">
                    <div class="wd-note-row__body">{{ $weapon->notes }}</div>
                    <span class="wd-note-row__user">{{ __('Antes del historial') }}</span>
                </div>
                <span></span>
            </article>
        @else
            <div class="wd-empty">
                <p class="wd-empty__title">{{ __('Sin notas registradas') }}</p>
                <p>{{ __('El historial se irá llenando con asignaciones, novedades y actualizaciones del arma.') }}</p>
            </div>
        @endif
    @endforelse
</div>
