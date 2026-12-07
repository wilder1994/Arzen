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

<section class="wd-panel wd-panel--datos" aria-labelledby="wd-datos-title">
    <header class="wd-panel__head">
        <h4 class="wd-panel__title" id="wd-datos-title">{{ __('Datos del arma') }}</h4>
    </header>

    <div class="wd-band">
        <p class="wd-band__label">{{ __('Características') }}</p>
        <dl class="wd-dl wd-dl--4">
            <div class="wd-dl__item">
                <dt>{{ __('Tipo') }}</dt>
                <dd>
                    @if ($weapon->weapon_type)
                        <span class="wd-chip wd-chip--type">{{ $weapon->weapon_type }}</span>
                    @else
                        —
                    @endif
                </dd>
            </div>
            <div class="wd-dl__item">
                <dt>{{ __('Calibre') }}</dt>
                <dd>{{ $weapon->caliber ?: '—' }}</dd>
            </div>
            <div class="wd-dl__item">
                <dt>{{ __('Marca') }}</dt>
                <dd>{{ $weapon->brand ?: '—' }}</dd>
            </div>
            <div class="wd-dl__item">
                <dt>{{ __('Número de serie') }}</dt>
                <dd class="pf-num">{{ $weapon->serial_number ?: '—' }}</dd>
            </div>
        </dl>
    </div>

    <div class="wd-band">
        <p class="wd-band__label">{{ __('Permiso') }}</p>
        <dl class="wd-dl wd-dl--4">
            <div class="wd-dl__item">
                <dt>{{ __('Tipo') }}</dt>
                <dd>
                    @if ($permitTypeLabel)
                        <span class="wd-chip wd-chip--permit">{{ $permitTypeLabel }}</span>
                    @else
                        —
                    @endif
                </dd>
            </div>
            <div class="wd-dl__item">
                <dt>{{ __('Número') }}</dt>
                <dd class="pf-num">{{ $weapon->permit_number ?: '—' }}</dd>
            </div>
            <div class="wd-dl__item">
                <dt>{{ __('Vence') }}</dt>
                <dd class="pf-num">{{ $expiryDate ?: '—' }}</dd>
            </div>
            <div class="wd-dl__item">
                <dt>{{ __('Estado') }}</dt>
                <dd>
                    @if ($expiryDate)
                        @if ($isExpired)
                            <span class="wd-chip wd-chip--danger">{{ __('Vencido') }}</span>
                        @else
                            <span class="wd-chip wd-chip--ok">{{ __('Vigente') }}</span>
                        @endif
                    @else
                        —
                    @endif
                </dd>
            </div>
        </dl>
    </div>

    <div class="wd-band wd-band--last">
        <p class="wd-band__label">{{ __('Titular') }}</p>
        <dl class="wd-dl wd-dl--1">
            <div class="wd-dl__item">
                <dt>{{ __('Entidad propietaria') }}</dt>
                <dd>{{ $ownerName }}</dd>
            </div>
        </dl>
        <p class="wd-note">{{ __('El dueño es la empresa. El responsable operativo se define en el destino.') }}</p>
    </div>
</section>
