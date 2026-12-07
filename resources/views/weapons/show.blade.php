<x-app-layout header-compact>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="sj-type-page text-gray-900">{{ $weapon->internal_code ?? $weapon->serial_number }}</h1>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @can('update', $weapon)
                    <a href="{{ route('weapons.edit', $weapon) }}" class="sj-ui-btn sj-ui-btn--primary sj-ui-btn--sm">{{ __('Editar') }}</a>
                @endcan
                <a href="{{ $backUrl }}" class="sj-ui-btn sj-ui-btn--ghost sj-ui-btn--sm">{{ $backLabel }}</a>
            </div>
        </div>
    </x-slot>

    @php
        $isMaintenanceFlow = $weapon->isForMaintenance() || ($pendingTransferForWeapon?->isForMaintenance());
        $canSeeOperations = Auth::user()->isAdmin() || Auth::user()->isResponsible();
    @endphp

    <div class="py-4">
        <div class="sj-page-shell sj-page-shell--wide pf wd">
            @if (session('status'))
                <div class="wd-flash wd-flash--ok" role="status">
                    {{ session('status') }}
                </div>
            @endif

            @if ($pendingTransferForWeapon ?? null)
                @php
                    $pendingTransferForWeapon->loadMissing(['requestedBy', 'toUser']);
                @endphp
                <div class="wd-flash wd-flash--warn" role="status">
                    <p class="wd-flash__title">{{ __('Transferencia pendiente') }}</p>
                    <p>
                        @if (auth()->user()?->isAdmin())
                            {{ __('Esta arma está en transferencia pendiente. Enviada por :from; debe aceptarla :to.', [
                                'from' => $pendingTransferForWeapon->requestedBy?->name ?? __('—'),
                                'to' => $pendingTransferForWeapon->toUser?->name ?? __('—'),
                            ]) }}
                        @else
                            {{ __('Esta arma tiene una transferencia pendiente de aceptación. No puede modificar su destino ni sus asignaciones hasta que se resuelva.') }}
                        @endif
                    </p>
                    <a href="{{ route('transfers.index', request()->filled('return') ? ['return' => request('return')] : []) }}" class="wd-flash__link">{{ __('Ir a transferencias') }}</a>
                </div>
            @endif

            <p class="wd-updated">
                {{ __('Última actualización:') }} {{ $weapon->updated_at->format('Y-m-d') }}
            </p>

            <div @class(['wd-grid', 'wd-grid--single' => ! $canSeeOperations])>
                <div class="wd-col wd-col--left">
                    @include('weapons.partials.show.datos')
                    @include('weapons.partials.show.notes')
                    @include('weapons.partials.documents', ['embedded' => true])
                </div>

                @if ($canSeeOperations)
                <div class="wd-col wd-col--right">
                        <section class="wd-panel wd-panel--ops" aria-labelledby="wd-ops-title">
                            <header class="wd-panel__head">
                                <h4 class="wd-panel__title" id="wd-ops-title">{{ __('Operación') }}</h4>
                            </header>

                            <div class="wd-band" data-help-mark="2">
                                <p class="wd-band__label">{{ __('Destino operativo') }}</p>
                                @if ($isMaintenanceFlow)
                                    <dl class="wd-dl wd-dl--2">
                                        <div class="wd-dl__item">
                                            <dt>{{ __('Cliente') }}</dt>
                                            <dd>{{ $weapon->activeClientAssignment?->client?->name ?? __('Sin destino') }}</dd>
                                        </div>
                                        <div class="wd-dl__item">
                                            <dt>{{ __('Responsable') }}</dt>
                                            <dd>{{ $weapon->activeClientAssignment?->responsible?->name ?? __('Sin responsable asignado') }}</dd>
                                        </div>
                                    </dl>
                                    <p class="wd-note">{{ __('Sin cambio de destino mientras esté para mantenimiento o con solicitud pendiente.') }}</p>
                                @else
                                    @include('weapons.partials.assignment_client')
                                @endif
                            </div>

                            <div class="wd-band wd-band--custody" data-help-mark="3">
                                <p class="wd-band__label">
                                    {{ $weapon->isForMaintenance() ? __('Para mantenimiento') : __('Asignación y custodia') }}
                                </p>
                                @include('weapons.partials.assignment_custody')
                            </div>

                            @unless ($isMaintenanceFlow)
                                <div class="wd-band wd-band--last wd-band--grow" data-help-mark="4">
                                    <p class="wd-band__label">{{ __('Asignación interna') }}</p>
                                    @include('weapons.partials.assignment_internal')
                                </div>
                            @endunless
                        </section>
                </div>
                @endif
            </div>

            <div class="wd-photos-wrap" data-help-mark="5">
                @include('weapons.partials.photos', ['compact' => true])
            </div>
        </div>
    </div>

    @include('weapons.partials.show.help')
</x-app-layout>
