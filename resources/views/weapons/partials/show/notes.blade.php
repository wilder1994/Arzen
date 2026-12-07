@php
    if (! $weapon->relationLoaded('histories')) {
        $weapon->load([
            'histories' => fn ($query) => $query->orderByDesc('created_at')->orderByDesc('id'),
            'histories.user',
        ]);
    }
    $historyEntries = $weapon->histories;
    $historyCount = $historyEntries->count();
@endphp

<section class="wd-panel wd-panel--notes" aria-labelledby="wd-notes-title">
    <header class="wd-panel__head">
        <h4 class="wd-panel__title" id="wd-notes-title">{{ __('Notas') }}</h4>
        <span class="wd-panel__aside pf-num">{{ trans_choice('{0} Sin registros|{1} :count registro|[2,*] :count registros', $historyCount, ['count' => $historyCount]) }}</span>
    </header>
    @include('weapons.partials.history-panel')
</section>
