<section class="space-y-6">
    <header>
        <h2 class="sj-type-section text-gray-900">
            {{ __('Eliminar cuenta') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __('Al eliminar tu cuenta, todos sus recursos y datos se eliminarán de forma permanente. Antes de eliminarla, descarga cualquier información que desees conservar.') }}
        </p>
    </header>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >{{ __('Eliminar cuenta') }}</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" maxWidth="md" variant="pf" focusable>
        <form method="post" action="{{ route('profile.destroy') }}">
            @csrf
            @method('delete')

            <div class="pf-modal__header">
                <h2 class="pf-modal__title">{{ __('¿Estás seguro de que deseas eliminar tu cuenta?') }}</h2>
                <button type="button" class="pf-modal__close" x-on:click="$dispatch('close')" aria-label="{{ __('Cerrar') }}">&times;</button>
            </div>
            <div class="pf-modal__body">
                <p class="pf-modal__note" style="font-size: .75rem; color: var(--pf-text);">
                    {{ __('Al eliminar tu cuenta, todos sus recursos y datos se eliminarán de forma permanente. Ingresa tu contraseña para confirmar la eliminación.') }}
                </p>
                <x-input-label for="password" value="{{ __('Contraseña') }}" class="sr-only" />
                <input id="password" name="password" type="password" class="pf-input" placeholder="{{ __('Contraseña') }}">
                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>
            <div class="pf-modal__footer">
                <span></span>
                <span class="pf-modal__actions">
                    <button type="button" class="pf-btn" x-on:click="$dispatch('close')">{{ __('Cancelar') }}</button>
                    <button type="submit" class="pf-btn pf-btn--danger">{{ __('Eliminar cuenta') }}</button>
                </span>
            </div>
        </form>
    </x-modal>
</section>




