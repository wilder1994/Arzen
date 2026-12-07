<x-modal name="weapon-incident-case" maxWidth="6xl" variant="pf">
    <div class="pf-modal__header">
        <div class="ni-stack">
            <h3 class="pf-modal__title" id="incident-case-title">{{ __('Expediente') }}</h3>
            <p class="pf-modal__note" id="incident-case-sub"></p>
        </div>
        <button type="button" class="pf-modal__close" x-on:click="$dispatch('close-modal', 'weapon-incident-case')" aria-label="{{ __('Cerrar') }}">&times;</button>
    </div>

    <div class="pf-modal__body">
        <div id="incident-case-body">
            <p class="pf-empty">{{ __('Cargando expediente…') }}</p>
        </div>
    </div>

    <div class="pf-modal__footer">
        <span></span>
        <span class="pf-modal__actions">
            <button type="button" class="pf-btn pf-btn--primary" x-on:click="$dispatch('close-modal', 'weapon-incident-case')">{{ __('Cerrar') }}</button>
        </span>
    </div>
</x-modal>

<div id="incident-preview-modal" class="ni-preview-modal" hidden>
    <button type="button" class="ni-preview-modal__backdrop" data-incident-preview-close aria-label="{{ __('Cerrar') }}"></button>
    <div class="ni-preview-modal__panel" role="dialog" aria-modal="true" aria-labelledby="incident-preview-title">
        <div class="ni-preview-modal__bar">
            <strong id="incident-preview-title" class="ni-preview-modal__name">{{ __('Vista previa') }}</strong>
            <button type="button" class="pf-btn pf-btn--sm" data-incident-preview-close>{{ __('Cerrar') }}</button>
        </div>
        <p id="incident-preview-status" class="ni-preview-modal__status" hidden></p>
        <iframe id="incident-preview-frame" class="ni-preview-modal__frame" title="{{ __('Vista previa del documento') }}" src="about:blank" hidden></iframe>
    </div>
</div>
