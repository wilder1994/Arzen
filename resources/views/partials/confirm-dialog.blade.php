<div
    id="arzen-confirm"
    class="sj-site-modal"
    hidden
    data-title="{{ __('Confirmación') }}"
    data-confirm-label="{{ __('Confirmar') }}"
    data-cancel-label="{{ __('Cancelar') }}"
>
    <div class="sj-site-modal__backdrop" data-confirm-cancel></div>
    <div class="sj-site-modal__panel" role="dialog" aria-modal="true" aria-labelledby="arzen-confirm-title">
        <h2 id="arzen-confirm-title" class="sj-type-section" data-confirm-title>{{ __('Confirmación') }}</h2>
        <p class="sj-confirm-message" data-confirm-message></p>
        <div class="sj-site-modal__actions">
            <button type="button" class="sj-ui-btn sj-ui-btn--ghost" data-confirm-cancel>{{ __('Cancelar') }}</button>
            <button type="button" class="sj-ui-btn sj-ui-btn--primary" data-confirm-accept>{{ __('Confirmar') }}</button>
        </div>
    </div>
</div>
