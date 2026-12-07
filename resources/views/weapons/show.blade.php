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

    <div class="py-6">
        <div class="sj-page-shell sj-page-shell--wide">
            @if (session('status'))
                <div class="rounded-lg bg-green-50 border border-green-200 p-4 mb-6 text-sm text-green-700">
                    {{ session('status') }}
                </div>
            @endif

            @if ($pendingTransferForWeapon ?? null)
                @php
                    $pendingTransferForWeapon->loadMissing(['requestedBy', 'toUser']);
                @endphp
                <div class="mb-6 rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950" role="status">
                    <p class="font-semibold">{{ __('Transferencia pendiente') }}</p>
                    <p class="mt-2">
                        @if (auth()->user()?->isAdmin())
                            {{ __('Esta arma está en transferencia pendiente. Enviada por :from; debe aceptarla :to.', [
                                'from' => $pendingTransferForWeapon->requestedBy?->name ?? __('—'),
                                'to' => $pendingTransferForWeapon->toUser?->name ?? __('—'),
                            ]) }}
                        @else
                            {{ __('Esta arma tiene una transferencia pendiente de aceptación. No puede modificar su destino ni sus asignaciones hasta que se resuelva.') }}
                        @endif
                    </p>
                    <a href="{{ route('transfers.index', request()->filled('return') ? ['return' => request('return')] : []) }}" class="mt-3 inline-block font-medium text-amber-900 underline hover:no-underline">{{ __('Ir a transferencias') }}</a>
                </div>
            @endif

            <p class="mb-4 text-right text-xs text-gray-500">
                {{ __('Última actualización:') }} {{ $weapon->updated_at->format('Y-m-d') }}
            </p>

            <div class="sj-weapon-detail-layout grid grid-cols-1 gap-4 xl:grid-cols-2 xl:items-stretch">
                <div class="sj-weapon-detail-col-left flex min-h-0 flex-col gap-4 xl:h-full">
                    <div class="sj-weapon-detail-col-left__meta shrink-0">
                        @include('weapons.partials.show.datos')
                    </div>
                    <div class="sj-weapon-detail-col-left__panels flex min-h-0 flex-col gap-4 xl:flex-1">
                        @include('weapons.partials.show.notes')
                        @include('weapons.partials.documents', ['embedded' => true])
                    </div>
                </div>

                <div class="sj-weapon-detail-col-right flex flex-col gap-4">
                    @if (Auth::user()->isAdmin() || Auth::user()->isResponsible())
                        <section class="sj-ui-card sj-weapon-detail-section sj-weapon-detail-ops">
                            <h4 class="sj-weapon-detail-section__title">{{ __('Operación') }}</h4>

                            <div class="sj-weapon-detail-facts__block">
                                <p class="sj-weapon-detail-facts__eyebrow">{{ __('Destino operativo') }}</p>
                                @if ($weapon->isForMaintenance() || ($pendingTransferForWeapon?->isForMaintenance()))
                                    <dl class="sj-weapon-detail-dl sj-weapon-detail-dl--pair">
                                        <div class="sj-weapon-detail-dl__item">
                                            <dt>{{ __('Cliente') }}</dt>
                                            <dd>{{ $weapon->activeClientAssignment?->client?->name ?? __('Sin destino') }}</dd>
                                        </div>
                                        <div class="sj-weapon-detail-dl__item">
                                            <dt>{{ __('Responsable') }}</dt>
                                            <dd>{{ $weapon->activeClientAssignment?->responsible?->name ?? __('Sin responsable asignado') }}</dd>
                                        </div>
                                    </dl>
                                    <p class="sj-weapon-detail-facts__note">{{ __('Sin cambio de destino mientras esté para mantenimiento o con solicitud pendiente.') }}</p>
                                @else
                                    @include('weapons.partials.assignment_client')
                                @endif
                            </div>

                            <div class="sj-weapon-detail-facts__rule" aria-hidden="true"></div>

                            <div class="sj-weapon-detail-facts__block space-y-3">
                                <p class="sj-weapon-detail-facts__eyebrow">
                                    {{ $weapon->isForMaintenance() ? __('Para mantenimiento') : __('Asignación y custodia') }}
                                </p>
                                @include('weapons.partials.assignment_custody')
                                @unless ($weapon->isForMaintenance() || ($pendingTransferForWeapon?->isForMaintenance()))
                                    @include('weapons.partials.assignment_internal')
                                @endunless
                            </div>
                        </section>
                    @endif
                </div>
            </div>

            <div class="mt-4">
                @include('weapons.partials.photos', ['compact' => true])
            </div>
        </div>
    </div>
</x-app-layout>
