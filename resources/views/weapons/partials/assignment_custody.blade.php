@php
    $custodyLabel = $weapon->custodyStatusLabel();
    $isForMaintenance = $weapon->isForMaintenance();
    $isEnMantenimiento = $weapon->isEnMantenimiento();
    $canManageCustody = $weapon->activeClientAssignment
        && ! $pendingTransferForWeapon
        && ! $isForMaintenance
        && ($custodyCanOperate ?? false)
        && (auth()->user()?->can('manageCustody', $weapon) ?? false);
@endphp

<style>
    .sj-custody-maint-btn {
        background-color: #fcd34d;
        border: none;
        color: #451a03;
    }
    .sj-custody-maint-btn:hover {
        background-color: #fbbf24;
    }
</style>

<div class="space-y-3">
    @if ($isForMaintenance)
        <div class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-2.5">
            <div class="text-[11px] font-medium uppercase tracking-wide text-amber-800">{{ __('Para mantenimiento') }}</div>
            <div class="mt-0.5 text-sm font-medium text-amber-950">
                {{ $custodyLabel ?: __('Armerillo') }}
                @if ($weapon->activePostAssignment?->post?->name)
                    <span class="text-amber-900">— {{ $weapon->activePostAssignment->post->name }}</span>
                @endif
            </div>
            <p class="mt-1 text-xs text-amber-900">
                {{ __('Fuera de operación; no se puede reasignar a puesto ni trabajador.') }}
            </p>
        </div>
    @elseif ($isEnMantenimiento)
        <div class="rounded-lg border border-violet-300 bg-violet-50 px-3 py-2.5">
            <div class="text-[11px] font-medium uppercase tracking-wide text-violet-800">{{ __('En mantenimiento') }}</div>
            <div class="mt-0.5 text-sm font-medium text-violet-950">
                {{ $custodyLabel }}
                @if ($weapon->activePostAssignment?->post?->name)
                    <span class="text-violet-900">— {{ $weapon->activePostAssignment->post->name }}</span>
                @endif
            </div>
        </div>
    @else
        <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5">
            <div class="text-[11px] font-medium uppercase tracking-wide text-slate-500">{{ __('Estado de custodia / taller') }}</div>
            <div class="mt-0.5 text-sm font-medium text-slate-900">
                @if ($custodyLabel)
                    {{ $custodyLabel }}
                    @if ($weapon->activePostAssignment?->post?->name)
                        <span class="text-slate-600">— {{ $weapon->activePostAssignment->post->name }}</span>
                    @endif
                @else
                    {{ __('Operación en campo o sin puesto de custodia especial') }}
                @endif
            </div>
        </div>
    @endif

    @if ($errors->has('custody'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800">
            {{ $errors->first('custody') }}
        </div>
    @endif

    @if ($custodyResponsibleMessage ?? null)
        <p class="text-sm text-amber-700">{{ $custodyResponsibleMessage }}</p>
    @endif

    @if ($isForMaintenance)
        <p class="text-sm text-amber-800">{{ __('Sin reasignación mientras esté para mantenimiento.') }}</p>
    @elseif (! $canManageCustody)
        @if ($pendingTransferForWeapon)
            <p class="text-sm text-amber-700">
                {{ $pendingTransferForWeapon->isForMaintenance()
                    ? __('Resuelva la solicitud para mantenimiento pendiente para usar custodia.')
                    : __('Resuelva la transferencia pendiente para usar custodia.') }}
            </p>
        @elseif (! $weapon->activeClientAssignment)
            <p class="text-sm text-amber-700">{{ __('Asigne destino operativo para usar custodia.') }}</p>
        @elseif (! ($custodyResponsibleMessage ?? null))
            <p class="text-sm text-amber-700">{{ __('No se puede usar custodia con la configuración actual del destino.') }}</p>
        @endif
    @else
        <div class="grid grid-cols-1 gap-3 xl:grid-cols-2">
            <form method="POST" action="{{ route('weapons.custody.armerillo', $weapon) }}" class="rounded-lg border border-emerald-200 bg-emerald-50/50 p-3 space-y-2">
                @csrf
                <div class="text-sm font-medium text-emerald-900">{{ __('Enviar a mi armerillo') }}</div>
                <div
                    class="relative"
                    data-assignment-combobox
                    data-empty-message="{{ __('No se encontraron armerillos.') }}"
                    data-combobox-remote-url="{{ route('armerillos.search') }}"
                    data-combobox-remote-central-label="{{ __('Miempresa') }}"
                >
                    <select name="post_id" required class="hidden" data-combobox-select data-empty-label="{{ __('Seleccione armerillo...') }}">
                        <option value="">{{ __('Seleccione armerillo...') }}</option>
                    </select>
                    <input
                        type="text"
                        data-combobox-search
                        class="sj-ui-field__control block w-full pr-10"
                        placeholder="{{ __('Buscar armerillo...') }}"
                        autocomplete="off"
                        spellcheck="false"
                        role="combobox"
                        aria-expanded="false"
                    >
                    <button type="button" data-combobox-toggle class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-500" aria-label="{{ __('Mostrar armerillos') }}">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.51a.75.75 0 01-1.08 0l-4.25-4.51a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                        </svg>
                    </button>
                    <div data-combobox-panel class="absolute left-0 right-0 z-20 mt-1 hidden max-h-60 overflow-y-auto rounded-md border border-slate-200 bg-white py-1 shadow-xl" role="listbox"></div>
                </div>
                <button type="submit" class="sj-ui-btn sj-ui-btn--primary sj-ui-btn--sm w-full">{{ __('Armerillo') }}</button>
            </form>

            <form method="POST" action="{{ route('weapons.custody.para_mantenimiento', $weapon) }}" class="rounded-lg border border-amber-200 bg-amber-50 p-3 space-y-2">
                @csrf
                <div class="text-sm font-medium text-amber-950">{{ __('Para mantenimiento') }}</div>
                <p class="text-xs text-amber-900">{{ __('Opcional: elija armerillo (incluye Armerillo general de Miempresa).') }}</p>
                <div
                    class="relative"
                    data-assignment-combobox
                    data-empty-message="{{ __('No se encontraron armerillos.') }}"
                    data-combobox-remote-url="{{ route('armerillos.search') }}"
                    data-combobox-remote-central-label="{{ __('Miempresa') }}"
                    data-combobox-clear-on-mismatch="false"
                >
                    <select name="post_id" class="hidden" data-combobox-select data-empty-label="{{ __('Automático / seleccione...') }}">
                        <option value="">{{ __('Automático / seleccione...') }}</option>
                    </select>
                    <input
                        type="text"
                        data-combobox-search
                        class="sj-ui-field__control block w-full pr-10"
                        placeholder="{{ __('Buscar armerillo...') }}"
                        autocomplete="off"
                        spellcheck="false"
                        role="combobox"
                        aria-expanded="false"
                    >
                    <button type="button" data-combobox-toggle class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-500" aria-label="{{ __('Mostrar armerillos') }}">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.51a.75.75 0 01-1.08 0l-4.25-4.51a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                        </svg>
                    </button>
                    <div data-combobox-panel class="absolute left-0 right-0 z-20 mt-1 hidden max-h-60 overflow-y-auto rounded-md border border-slate-200 bg-white py-1 shadow-xl" role="listbox"></div>
                </div>
                <button type="submit" class="sj-custody-maint-btn w-full rounded-lg px-3 py-2 text-xs font-semibold shadow-sm">{{ __('Para mantenimiento') }}</button>
            </form>
        </div>

        <div class="rounded-lg border border-violet-200 bg-violet-50/40 p-3 space-y-2">
            <div class="text-sm font-medium text-violet-900">{{ __('Enviar a armero (en mantenimiento)') }}</div>
            <form method="POST" action="{{ route('weapons.custody.armero', $weapon) }}" class="space-y-2">
                @csrf
                <div
                    class="relative"
                    data-assignment-combobox
                    data-empty-message="{{ __('No se encontraron armeros.') }}"
                >
                    <select name="supplier_id" required class="hidden" data-combobox-select>
                        <option value="">{{ __('Seleccione armero...') }}</option>
                        @foreach ($armeros as $supplier)
                            <option
                                value="{{ $supplier->id }}"
                                data-label="{{ $supplier->name }}"
                                data-search-text="{{ $supplier->name }}"
                            >{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                    <input
                        type="text"
                        data-combobox-search
                        class="sj-ui-field__control block w-full pr-10"
                        placeholder="{{ __('Buscar armero...') }}"
                        autocomplete="off"
                        spellcheck="false"
                        role="combobox"
                        aria-expanded="false"
                        @disabled($armeros->isEmpty())
                    >
                    <button
                        type="button"
                        data-combobox-toggle
                        class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-500 disabled:cursor-not-allowed disabled:opacity-50"
                        aria-label="{{ __('Mostrar armeros') }}"
                        @disabled($armeros->isEmpty())
                    >
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.51a.75.75 0 01-1.08 0l-4.25-4.51a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                        </svg>
                    </button>
                    <div data-combobox-panel class="absolute left-0 right-0 z-20 mt-1 hidden max-h-60 overflow-y-auto rounded-md border border-slate-200 bg-white py-1 shadow-xl" role="listbox"></div>
                </div>
                <textarea name="description" required maxlength="1000" rows="2" class="sj-ui-field__control block w-full" placeholder="{{ __('Descripción de lo que se envía') }}"></textarea>
                <button type="submit" class="sj-ui-btn sj-ui-btn--primary sj-ui-btn--sm w-full" @disabled($armeros->isEmpty())>{{ __('Enviar a armero') }}</button>
            </form>
        </div>
    @endif
</div>
