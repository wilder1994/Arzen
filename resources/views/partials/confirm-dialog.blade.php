<div
    id="arzen-confirm"
    class="pf-modal wd"
    hidden
    data-title="{{ __('Confirmación') }}"
    data-confirm-label="{{ __('Confirmar') }}"
    data-cancel-label="{{ __('Cancelar') }}"
>
    <div class="pf-modal__backdrop" data-confirm-cancel></div>
    <div class="pf pf-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="arzen-confirm-title">
        <div class="pf-modal__header">
            <h2 id="arzen-confirm-title" class="pf-modal__title" data-confirm-title>{{ __('Confirmación') }}</h2>
            <button type="button" class="pf-modal__close" data-confirm-cancel aria-label="{{ __('Cerrar') }}">&times;</button>
        </div>
        <div class="pf-modal__body">
            <p class="pf-modal__note" data-confirm-message></p>
        </div>
        <div class="pf-modal__footer">
            <span></span>
            <span class="pf-modal__actions">
                <button type="button" class="pf-btn" data-confirm-cancel>{{ __('Cancelar') }}</button>
                <button type="button" class="pf-btn pf-btn--primary" data-confirm-accept>{{ __('Confirmar') }}</button>
            </span>
        </div>
    </div>
</div>
