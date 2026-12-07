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
