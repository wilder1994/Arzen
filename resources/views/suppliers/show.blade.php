<x-app-layout header-compact>
    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <a href="{{ route('suppliers.index') }}" class="pf-head__back">&larr; {{ __('Proveedores') }}</a>
                <h2>{{ $supplier->name }}</h2>
                <span class="pf-head__sub">{{ $supplier->typeLabel() }}@if ($supplier->nit) · {{ $supplier->nit }}@endif</span>
            </div>
        </div>
    </x-slot>

    <div class="suppliers-page py-2">
        <div class="sj-page-shell sj-page-shell--wide">
            <div class="pf wd uf">
                @if (session('status'))
                    <div class="wd-flash wd-flash--ok" role="status"><p>{{ session('status') }}</p></div>
                @endif
                @if ($errors->any())
                    <div class="wd-flash wd-flash--danger" role="alert"><p>{{ $errors->first() }}</p></div>
                @endif

                @if ($canManage)
                    <div class="pf-toolbar suppliers-toolbar">
                        <span class="pf-toolbar__spacer"></span>
                        <a href="{{ route('suppliers.edit', $supplier) }}" class="pf-btn">{{ __('Editar') }}</a>
                        <form method="POST" action="{{ route('suppliers.archive', $supplier) }}">
                            @csrf
                            @method('PATCH')
                            <button class="pf-btn" type="submit">{{ $supplier->isArchived() ? __('Reactivar') : __('Archivar') }}</button>
                        </form>
                        <form method="POST" action="{{ route('suppliers.destroy', $supplier) }}" data-confirm="{{ __('¿Eliminar este proveedor?') }}" data-confirm-tone="danger">
                            @csrf
                            @method('DELETE')
                            <button class="pf-btn" type="submit">{{ __('Eliminar') }}</button>
                        </form>
                    </div>
                @endif

                <section class="uf-section">
                    <div class="uf-section__head">
                        <h3 class="uf-section__title">{{ __('Ficha') }}</h3>
                    </div>
                    <div class="uf-section__body suppliers-ficha">
                        <div>
                            <span class="uf-label">{{ __('Contacto') }}</span>
                            <p>{{ $supplier->contact_name ?: '—' }}</p>
                        </div>
                        <div>
                            <span class="uf-label">{{ __('Teléfono') }}</span>
                            <p>{{ $supplier->phone ?: '—' }}</p>
                        </div>
                        <div>
                            <span class="uf-label">{{ __('Correo') }}</span>
                            <p>{{ $supplier->email ?: '—' }}</p>
                        </div>
                        <div>
                            <span class="uf-label">{{ __('Dirección') }}</span>
                            <p>{{ trim($supplier->address.' '.$supplier->city) ?: '—' }}</p>
                        </div>
                        <div class="uf-field--wide">
                            <span class="uf-label">{{ __('Responsables') }}</span>
                            <p>{{ $supplier->responsables->pluck('name')->join(', ') ?: '—' }}</p>
                        </div>
                    </div>
                </section>

                @if ($canManage)
                    <section class="uf-section">
                        <div class="uf-section__head">
                            <h3 class="uf-section__title">{{ __('Registrar movimiento') }}</h3>
                        </div>
                        <form method="POST" action="{{ route('suppliers.movements.store', $supplier) }}">
                            @csrf
                            <div class="uf-section__body">
                                <div class="uf-field">
                                    <label class="uf-label" for="movement-direction">{{ __('Movimiento') }}</label>
                                    <select id="movement-direction" name="direction" class="pf-select">
                                        <option value="enviado">{{ __('Enviado') }}</option>
                                        <option value="recibido">{{ __('Recibido') }}</option>
                                    </select>
                                </div>
                                <div class="uf-field">
                                    <label class="uf-label" for="movement-weapon">{{ __('Arma') }}</label>
                                    <select id="movement-weapon" name="weapon_id" class="pf-select">
                                        <option value="">{{ __('Sin arma') }}</option>
                                        @foreach ($weapons as $weapon)
                                            <option value="{{ $weapon->id }}">{{ $weapon->serial_number }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="uf-field uf-field--wide">
                                    <label class="uf-label" for="movement-description">{{ __('Descripción') }}</label>
                                    <textarea id="movement-description" name="description" required class="pf-input" placeholder="{{ __('Arma, munición, proveedores u otra cosa') }}"></textarea>
                                </div>
                            </div>
                            <div class="uf-actions">
                                <button class="pf-btn pf-btn--primary" type="submit">{{ __('Guardar') }}</button>
                            </div>
                        </form>
                    </section>
                @endif

                <div class="pf-table">
                    <div class="pf-row pf-row--head sp-move-row">
                        <span>{{ __('Fecha') }}</span>
                        <span>{{ __('Movimiento') }}</span>
                        <span>{{ __('Detalle') }}</span>
                        <span>{{ __('Munición') }}</span>
                        <span>{{ __('Proveedores') }}</span>
                    </div>
                    @forelse ($supplier->movements as $movement)
                        <div class="pf-row sp-move-row">
                            <span class="pf-cell-muted">{{ $movement->created_at?->format('Y-m-d H:i') }}</span>
                            <span>{{ $movement->direction === 'enviado' ? __('Enviado') : __('Recibido') }}</span>
                            <span class="pf-cell-trunc">{{ trim(($movement->weapon?->serial_number ? $movement->weapon->serial_number.' · ' : '').$movement->description) }}</span>
                            <span class="pf-cell-muted">{{ $movement->ammunition_summary ?: '—' }}</span>
                            <span class="pf-cell-muted">{{ $movement->provider_count ?? '—' }}</span>
                        </div>
                    @empty
                        <div class="pf-empty">{{ __('Sin movimientos.') }}</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    @include('suppliers.partials.help')
</x-app-layout>
