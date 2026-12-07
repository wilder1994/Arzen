@php
    $expiryDate = $weapon->permit_expires_at?->format('d/m/Y');
    $isExpired = $weapon->permit_expires_at && $weapon->permit_expires_at->isPast();
    $ownerName = trim((string) ($weapon->ownership_entity ?: ($companyName ?? ''))) ?: '—';
    $permitTypeLabel = match ($weapon->permit_type) {
        'porte' => __('Porte'),
        'tenencia' => __('Tenencia'),
        default => null,
    };
@endphp

<section class="sj-ui-card sj-weapon-detail-section sj-weapon-detail-facts">
    <h4 class="sj-weapon-detail-section__title">{{ __('Datos del arma') }}</h4>

    <div class="sj-weapon-detail-facts__block">
        <p class="sj-weapon-detail-facts__eyebrow">{{ __('Características') }}</p>
        <dl class="sj-weapon-detail-dl">
            <div class="sj-weapon-detail-dl__item">
                <dt>{{ __('Tipo') }}</dt>
                <dd>
                    @if ($weapon->weapon_type)
                        <span class="sj-weapon-detail-chip sj-weapon-detail-chip--type">{{ $weapon->weapon_type }}</span>
                    @else
                        —
                    @endif
                </dd>
            </div>
            <div class="sj-weapon-detail-dl__item">
                <dt>{{ __('Calibre') }}</dt>
                <dd>{{ $weapon->caliber ?: '—' }}</dd>
            </div>
            <div class="sj-weapon-detail-dl__item">
                <dt>{{ __('Marca') }}</dt>
                <dd>{{ $weapon->brand ?: '—' }}</dd>
            </div>
            <div class="sj-weapon-detail-dl__item">
                <dt>{{ __('Número de serie') }}</dt>
                <dd class="sj-weapon-detail-dl__mono">{{ $weapon->serial_number ?: '—' }}</dd>
            </div>
        </dl>
    </div>

    <div class="sj-weapon-detail-facts__rule" aria-hidden="true"></div>

    <div class="sj-weapon-detail-facts__block">
        <p class="sj-weapon-detail-facts__eyebrow">{{ __('Permiso') }}</p>
        <dl class="sj-weapon-detail-dl">
            <div class="sj-weapon-detail-dl__item">
                <dt>{{ __('Tipo') }}</dt>
                <dd>
                    @if ($permitTypeLabel)
                        <span class="sj-weapon-detail-chip sj-weapon-detail-chip--permit">{{ $permitTypeLabel }}</span>
                    @else
                        —
                    @endif
                </dd>
            </div>
            <div class="sj-weapon-detail-dl__item">
                <dt>{{ __('Número') }}</dt>
                <dd class="sj-weapon-detail-dl__mono">{{ $weapon->permit_number ?: '—' }}</dd>
            </div>
            <div class="sj-weapon-detail-dl__item">
                <dt>{{ __('Vence') }}</dt>
                <dd class="sj-weapon-detail-dl__mono">{{ $expiryDate ?: '—' }}</dd>
            </div>
            <div class="sj-weapon-detail-dl__item">
                <dt>{{ __('Estado') }}</dt>
                <dd>
                    @if ($expiryDate)
                        @if ($isExpired)
                            <span class="sj-weapon-detail-chip sj-weapon-detail-chip--danger">{{ __('Vencido') }}</span>
                        @else
                            <span class="sj-weapon-detail-chip sj-weapon-detail-chip--ok">{{ __('Vigente') }}</span>
                        @endif
                    @else
                        —
                    @endif
                </dd>
            </div>
        </dl>
    </div>

    <div class="sj-weapon-detail-facts__rule" aria-hidden="true"></div>

    <div class="sj-weapon-detail-facts__block">
        <p class="sj-weapon-detail-facts__eyebrow">{{ __('Titular') }}</p>
        <dl class="sj-weapon-detail-dl sj-weapon-detail-dl--single">
            <div class="sj-weapon-detail-dl__item">
                <dt>{{ __('Entidad propietaria') }}</dt>
                <dd>{{ $ownerName }}</dd>
            </div>
        </dl>
        <p class="sj-weapon-detail-facts__note">{{ __('El dueño es la empresa. El responsable operativo se define en el destino.') }}</p>
    </div>
</section>
