@forelse ($weapons as $weapon)
    @php
        $listStatus = \App\Support\WeaponListStatusResolver::for($weapon);
        $statusText = $listStatus['text'];
        $statusClass = $listStatus['text_class'];
        $incidentTone = $listStatus['tone'];
        $rowClass = $listStatus['row_class'];
        $internalAssignment = $weapon->activeWorkerAssignment ?? $weapon->activePostAssignment;
        $imprintChecked = $weapon->imprintIsCurrent();
        $destinationLabel = '-';
        if ($weapon->activeWorkerAssignment) {
            $destinationLabel = $weapon->activeWorkerAssignment->worker?->name ?? '-';
        } elseif ($weapon->activePostAssignment) {
            $destinationLabel = $weapon->activePostAssignment->post?->name ?? '-';
        }
    @endphp
    <tr
        class="weapon-row {{ $rowClass }} cursor-pointer"
        data-weapon-id="{{ $weapon->id }}"
        data-show-url="{{ route('weapons.show', $weapon) }}"
        data-edit-url="{{ route('weapons.edit', $weapon) }}"
        data-can-edit="{{ auth()->user()?->can('update', $weapon) ? '1' : '0' }}"
        data-export-client="{{ $weapon->operationalDisplayClient()?->name ?? __('Sin destino') }}"
        data-export-type="{{ $weapon->weapon_type }}"
        data-export-brand="{{ $weapon->brand }}"
        data-export-serial="{{ $weapon->serial_number }}"
        data-export-caliber="{{ $weapon->caliber }}"
        data-export-permit-type="{{ $weapon->permit_type ? \Illuminate\Support\Str::ucfirst($weapon->permit_type) : '-' }}"
        data-export-permit-number="{{ $weapon->permit_number ?? '-' }}"
        data-export-expires-at="{{ $weapon->permit_expires_at?->format('Y-m-d') ?? '-' }}"
        data-col-cliente="{{ $weapon->operationalDisplayClient()?->name ?? __('Sin destino') }}"
        data-col-tipo="{{ $weapon->weapon_type }}"
        data-col-marca="{{ $weapon->brand }}"
        data-col-serie="{{ $weapon->serial_number }}"
        data-col-calibre="{{ $weapon->caliber }}"
        data-col-capacidad="{{ $weapon->capacity ?? '-' }}"
        data-col-tipo_permiso="{{ $weapon->permit_type ? \Illuminate\Support\Str::ucfirst($weapon->permit_type) : '-' }}"
        data-col-numero_permiso="{{ $weapon->permit_number ?? '-' }}"
        data-col-vence="{{ $weapon->permit_expires_at?->format('Y-m-d') ?? '-' }}"
        data-col-estado="{{ $statusText }}"
        data-col-municion="{{ $internalAssignment?->ammo_count ?? '-' }}"
        data-col-proveedor="{{ $internalAssignment?->provider_count ?? '-' }}"
        data-col-responsable="{{ $weapon->operationalDisplayResponsible()?->name ?? '-' }}"
        data-col-destino="{{ $destinationLabel }}"
        data-col-cedula="{{ $weapon->activeWorkerAssignment?->worker?->document ?? '-' }}"
    >
        <td class="text-center whitespace-nowrap" data-searchable="false">
            <input
                type="checkbox"
                class="weapon-export-checkbox"
                value="{{ $weapon->id }}"
                aria-label="{{ __('Seleccionar arma :serial', ['serial' => $weapon->serial_number]) }}"
            >
        </td>
        <td class="min-w-[200px] whitespace-nowrap">{{ $weapon->operationalDisplayClient()?->name ?? __('Sin destino') }}</td>
        <td class="whitespace-nowrap">{{ $weapon->weapon_type }}</td>
        <td class="whitespace-nowrap">{{ $weapon->brand }}</td>
        <td class="whitespace-nowrap pf-num">{{ $weapon->serial_number }}</td>
        <td class="whitespace-nowrap">{{ $weapon->caliber }}</td>
        <td class="whitespace-nowrap text-center pf-num">{{ $weapon->capacity ?? '-' }}</td>
        <td class="whitespace-nowrap">{{ $weapon->permit_type ? \Illuminate\Support\Str::ucfirst($weapon->permit_type) : '-' }}</td>
        <td class="whitespace-nowrap">{{ $weapon->permit_number ?? '-' }}</td>
        <td class="whitespace-nowrap pf-num">{{ $weapon->permit_expires_at?->format('Y-m-d') ?? '-' }}</td>
        <td class="whitespace-nowrap">
            <span class="weapon-incident-status">
                <span class="weapon-incident-status__dot weapon-incident-status__dot--{{ $incidentTone }}" title="{{ $statusText }}"></span>
                <span class="{{ $statusClass }}">{{ $statusText }}</span>
            </span>
        </td>
        <td class="whitespace-nowrap text-center pf-num">
            {{ $internalAssignment?->ammo_count ?? '-' }}
        </td>
        <td class="whitespace-nowrap text-center pf-num">
            {{ $internalAssignment?->provider_count ?? '-' }}
        </td>
        <td class="min-w-[200px] whitespace-nowrap">{{ $weapon->operationalDisplayResponsible()?->name ?? '-' }}</td>
        <td class="min-w-[220px] whitespace-nowrap">{{ $destinationLabel }}</td>
        <td class="whitespace-nowrap pf-num">
            {{ $weapon->activeWorkerAssignment?->worker?->document ?? '-' }}
        </td>
        <td class="text-center whitespace-nowrap" data-searchable="false">
            @if ($imprintChecked)
                <span class="wp-list__imprint" title="{{ __('Foto de impronta aceptada desde Revista armas') }}" aria-label="{{ __('Impronta recibida') }}">&#10003;</span>
            @else
                <span class="pf-cell-muted" aria-label="{{ __('Impronta pendiente') }}">&mdash;</span>
            @endif
        </td>
    </tr>
@empty
    <tr>
        <td colspan="16" class="wp-list__empty">
            {{ __('No hay armas registradas.') }}
        </td>
    </tr>
@endforelse
