<x-app-layout>
    <x-slot name="header">
        <div class="sj-section-header">
            <div class="sj-section-header__main">
                <h2 class="sj-section-header__title">{{ $supplier->name }}</h2>
                <p class="sj-section-header__subtitle">{{ $supplier->typeLabel() }}@if ($supplier->nit) · {{ $supplier->nit }}@endif</p>
            </div>
            @if ($canManage)
                <div class="sj-section-header__actions">
                    <a href="{{ route('suppliers.index') }}" class="sj-ui-btn sj-ui-btn--ghost">{{ __('Volver') }}</a>
                    <a href="{{ route('suppliers.edit', $supplier) }}" class="sj-ui-btn sj-ui-btn--ghost">{{ __('Editar') }}</a>
                    <form method="POST" action="{{ route('suppliers.archive', $supplier) }}">
                        @csrf
                        @method('PATCH')
                        <button class="sj-ui-btn sj-ui-btn--ghost" type="submit">{{ $supplier->isArchived() ? __('Reactivar') : __('Archivar') }}</button>
                    </form>
                    <form method="POST" action="{{ route('suppliers.destroy', $supplier) }}" data-confirm="{{ __('¿Eliminar este proveedor?') }}" data-confirm-tone="danger">
                        @csrf
                        @method('DELETE')
                        <button class="sj-ui-btn sj-ui-btn--danger sj-ui-btn--sm" type="submit">{{ __('Eliminar') }}</button>
                    </form>
                </div>
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="sj-page-shell sj-page-shell--wide space-y-4">
            @if (session('status'))
                <div class="rounded border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
            @endif

            <section class="sj-ui-card">
                <div class="sj-ui-card__body p-6">
                    <h3 class="sj-form-section__title">{{ __('Ficha') }}</h3>
                    <div class="sj-form-grid sj-form-grid--two text-sm">
                        <p><span class="sj-company__hint">{{ __('Contacto') }}</span><br>{{ $supplier->contact_name ?: '—' }}</p>
                        <p><span class="sj-company__hint">{{ __('Teléfono') }}</span><br>{{ $supplier->phone ?: '—' }}</p>
                        <p><span class="sj-company__hint">{{ __('Correo') }}</span><br>{{ $supplier->email ?: '—' }}</p>
                        <p><span class="sj-company__hint">{{ __('Dirección') }}</span><br>{{ trim($supplier->address.' '.$supplier->city) ?: '—' }}</p>
                        <p class="sm:col-span-2"><span class="sj-company__hint">{{ __('Responsables') }}</span><br>{{ $supplier->responsables->pluck('name')->join(', ') ?: '—' }}</p>
                    </div>
                </div>
            </section>

            @if ($canManage)
                <section class="sj-ui-card">
                    <div class="sj-ui-card__body p-6">
                        <h3 class="sj-form-section__title">{{ __('Registrar movimiento') }}</h3>
                        <form method="POST" action="{{ route('suppliers.movements.store', $supplier) }}" class="sj-form-grid sj-form-grid--two">
                            @csrf
                            <div class="sj-ui-field">
                                <label class="sj-ui-field__label" for="movement-direction">{{ __('Movimiento') }}</label>
                                <select id="movement-direction" name="direction" class="sj-ui-field__control">
                                    <option value="enviado">{{ __('Enviado') }}</option>
                                    <option value="recibido">{{ __('Recibido') }}</option>
                                </select>
                            </div>
                            <div class="sj-ui-field">
                                <label class="sj-ui-field__label" for="movement-weapon">{{ __('Arma') }}</label>
                                <select id="movement-weapon" name="weapon_id" class="sj-ui-field__control">
                                    <option value="">{{ __('Sin arma') }}</option>
                                    @foreach ($weapons as $weapon)
                                        <option value="{{ $weapon->id }}">{{ $weapon->serial_number }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sj-ui-field sm:col-span-2">
                                <label class="sj-ui-field__label" for="movement-description">{{ __('Descripción') }}</label>
                                <textarea id="movement-description" name="description" required class="sj-ui-field__control" placeholder="{{ __('Arma, munición, proveedores u otra cosa') }}"></textarea>
                            </div>
                            <div class="sj-form-actions sm:col-span-2">
                                <button class="sj-ui-btn sj-ui-btn--primary" type="submit">{{ __('Guardar') }}</button>
                            </div>
                        </form>
                    </div>
                </section>
            @endif

            <div class="sj-table-wrap">
                <table class="sj-table sj-table--align-left sj-table--compact">
                    <thead>
                        <tr>
                            <th>{{ __('Fecha') }}</th>
                            <th>{{ __('Movimiento') }}</th>
                            <th class="sj-col-grow">{{ __('Detalle') }}</th>
                            <th>{{ __('Munición') }}</th>
                            <th>{{ __('Proveedores') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($supplier->movements as $movement)
                            <tr>
                                <td>{{ $movement->created_at?->format('Y-m-d H:i') }}</td>
                                <td>{{ $movement->direction === 'enviado' ? __('Enviado') : __('Recibido') }}</td>
                                <td class="sj-col-grow">{{ trim(($movement->weapon?->serial_number ? $movement->weapon->serial_number.' · ' : '').$movement->description) }}</td>
                                <td>{{ $movement->ammunition_summary ?: '—' }}</td>
                                <td>{{ $movement->provider_count ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5">{{ __('Sin movimientos.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
