@php
    $custodyLabel = $weapon->custodyStatusLabel();
    $canManageCustody = $weapon->activeClientAssignment
        && ! $pendingTransferForWeapon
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

<div class="space-y-4">
    <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('Estado de custodia / taller') }}</div>
        <div class="mt-1 text-sm font-medium text-slate-900">
            @if ($custodyLabel)
                {{ $custodyLabel }}
                @if ($weapon->activePostAssignment?->post?->name)
                    <span class="text-slate-600">— {{ $weapon->activePostAssignment->post->name }}</span>
                    @if ($weapon->activePostAssignment->for_maintenance)
                        <span class="text-amber-800">— {{ __('para mantenimiento') }}</span>
                    @endif
                @endif
            @else
                {{ __('Operación en campo o sin puesto de custodia especial') }}
            @endif
        </div>
        <p class="mt-2 text-xs text-slate-500">
            {{ __('Elija un armerillo existente. Para mantenimiento queda en esa misma caja, fuera de operación.') }}
        </p>
    </div>

    @if ($errors->has('custody'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ $errors->first('custody') }}
        </div>
    @endif

    @if ($custodyResponsibleMessage ?? null)
        <p class="text-sm text-amber-700">{{ $custodyResponsibleMessage }}</p>
    @endif

    @if (! $canManageCustody)
        @if ($pendingTransferForWeapon)
            <p class="text-sm text-amber-700">{{ __('Resuelva la transferencia pendiente para usar custodia.') }}</p>
        @elseif (! $weapon->activeClientAssignment)
            <p class="text-sm text-amber-700">{{ __('Asigne destino operativo para usar custodia.') }}</p>
        @elseif (! ($custodyResponsibleMessage ?? null))
            <p class="text-sm text-amber-700">{{ __('No se puede usar custodia con la configuración actual del destino.') }}</p>
        @endif
    @else
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2" data-custody-picker data-search-url="{{ route('armerillos.search') }}">
            <form method="POST" action="{{ route('weapons.custody.armerillo', $weapon) }}" class="rounded-lg border border-emerald-200 bg-emerald-50/50 p-3">
                @csrf
                <div class="text-sm font-semibold text-emerald-900">{{ __('Enviar a mi armerillo') }}</div>
                <input type="search" class="sj-ui-field__control mt-2 block w-full" data-armerillo-search placeholder="{{ __('Buscar armerillo') }}" autocomplete="off">
                <select name="post_id" required class="sj-ui-field__control mt-2 block w-full" data-armerillo-select>
                    <option value="">{{ __('Seleccione armerillo...') }}</option>
                </select>
                <button type="submit" class="sj-ui-btn sj-ui-btn--primary sj-ui-btn--sm mt-3 w-full">{{ __('Armerillo') }}</button>
            </form>

            <form method="POST" action="{{ route('weapons.custody.para_mantenimiento', $weapon) }}" class="rounded-lg border border-amber-200 bg-amber-50 p-3">
                @csrf
                <div class="text-sm font-semibold text-amber-950">{{ __('Para mantenimiento') }}</div>
                <input type="search" class="sj-ui-field__control mt-2 block w-full" data-armerillo-search placeholder="{{ __('Buscar armerillo') }}" autocomplete="off">
                <select name="post_id" required class="sj-ui-field__control mt-2 block w-full" data-armerillo-select>
                    <option value="">{{ __('Seleccione armerillo...') }}</option>
                </select>
                <button type="submit" class="sj-custody-maint-btn mt-3 w-full rounded-lg px-3 py-2 text-xs font-bold shadow-md">{{ __('Para mantenimiento') }}</button>
            </form>
        </div>

        <div class="rounded-lg border border-violet-200 bg-violet-50/40 p-4 space-y-3">
            <div class="text-sm font-semibold text-violet-900">{{ __('Enviar a armero') }}</div>
            <form method="POST" action="{{ route('weapons.custody.armero', $weapon) }}" class="space-y-3">
                @csrf
                <select name="supplier_id" required class="sj-ui-field__control block w-full">
                    <option value="">{{ __('Seleccione armero...') }}</option>
                    @foreach ($armeros as $supplier)
                        <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                    @endforeach
                </select>
                <textarea name="description" required maxlength="1000" class="sj-ui-field__control block w-full" placeholder="{{ __('Descripción de lo que se envía') }}"></textarea>
                <button type="submit" class="sj-ui-btn sj-ui-btn--primary sj-ui-btn--sm w-full" @disabled($armeros->isEmpty())>{{ __('Enviar a armero') }}</button>
            </form>
        </div>
    @endif
</div>

<script>
    document.querySelectorAll('[data-custody-picker] form').forEach((form) => {
        const input = form.querySelector('[data-armerillo-search]');
        const select = form.querySelector('[data-armerillo-select]');
        const url = form.parentElement.dataset.searchUrl;
        let timer = null;
        const load = () => {
            fetch(url + '?q=' + encodeURIComponent(input.value), { headers: { 'Accept': 'application/json' } })
                .then((response) => response.json())
                .then((rows) => {
                    const current = select.value;
                    select.innerHTML = '<option value="">' + @js(__('Seleccione armerillo...')) + '</option>';
                    rows.forEach((row) => {
                        const option = document.createElement('option');
                        option.value = row.id;
                        option.textContent = row.name + (row.installation ? ' · ' + row.installation : '');
                        select.appendChild(option);
                    });
                    if ([...select.options].some((option) => option.value === current)) {
                        select.value = current;
                    }
                });
        };
        input.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(load, 200);
        });
        load();
    });
</script>
