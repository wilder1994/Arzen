<x-app-layout>
    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <h2>{{ __('Revista armas') }}</h2>
                <span class="pf-head__sub">{{ __('Revistas recibidas de cada usuario de campo (PDF)') }}</span>
            </div>

            <div class="pf-keystats">
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value">{{ $deliveredCount }}<span class="pf-cell-muted"> / {{ $dueCount }}</span></span>
                    <span class="pf-keystats__label">{{ __('han entregado') }}</span>
                </span>
            </div>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="sj-page-shell sj-page-shell--wide">
            <section class="pf wd rv">
                @include('revista-armas.partials.tabs', ['active' => 'entregas'])

                @if (session('status'))
                    <div class="wd-flash wd-flash--ok" role="status"><p>{{ session('status') }}</p></div>
                @endif
                @if ($errors->any())
                    <div class="wd-flash wd-flash--danger" role="alert"><p>{{ $errors->first() }}</p></div>
                @endif

                <form method="GET" action="{{ route('revista-armas.entregas.index') }}" class="pf-toolbar">
                    <label class="grid gap-1">
                        <span class="pf-eyebrow">{{ __('Periodo') }}</span>
                        <select name="periodo" class="pf-select" onchange="this.form.submit()">
                            @foreach ($periodOptions as $value => $label)
                                <option value="{{ $value }}" @selected($period === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <span class="pf-toolbar__spacer"></span>
                    <span class="rv-progress" aria-hidden="true"><i style="width: {{ $dueCount > 0 ? round($deliveredCount / $dueCount * 100) : 0 }}%"></i></span>
                    <span class="pf-toolbar__meta">{{ __(':done de :total usuarios con revista programada en este periodo', ['done' => $deliveredCount, 'total' => $dueCount]) }}</span>
                </form>

                <p class="rv-upload-note" style="margin-bottom: 0.5rem;">
                    {{ __('Registre aquí el PDF de la revista que entregó cada usuario de campo. Cada usuario tiene su propio programador (cada cuántos meses y qué días), así que el periodo no es siempre mensual. Subir el PDF solo marca la recepción: la columna Impronta se marca únicamente al aceptar la foto de impronta.') }}
                </p>

                <div class="pf-table">
                    <div class="pf-row pf-row--head rv-row rv-row--entregas">
                        <span>{{ __('Usuario de campo') }}</span>
                        <span>{{ __('Responsable') }}</span>
                        <span>{{ __('Programación') }}</span>
                        <span class="pf-cell-r">{{ __('Armas') }}</span>
                        <span>{{ __('Entrega') }}</span>
                        <span></span>
                    </div>

                    @forelse ($rows as $row)
                        @php
                            $fieldUser = $row['user'];
                            $delivery = $row['delivery'];
                        @endphp
                        <div class="pf-row rv-row rv-row--entregas" style="{{ $row['due'] || $delivery ? '' : 'opacity:.6' }}">
                            <span class="rv-cell-stack">
                                <span><strong>{{ $fieldUser->name }}</strong></span>
                                <span class="pf-cell-muted">{{ $fieldUser->email }}</span>
                            </span>
                            <span class="pf-cell-trunc pf-cell-muted">{{ $fieldUser->fieldOwner?->name ?? '—' }}</span>
                            <span class="rv-cell-stack">
                                <span>{{ $row['schedule'] }}</span>
                                <span class="pf-cell-muted">{{ $row['due'] ? __('Le toca este periodo') : __('No le toca este periodo') }}</span>
                            </span>
                            <span class="pf-cell-r pf-num">{{ $row['weapons'] }}</span>
                            <span class="pf-state">
                                @if ($delivery)
                                    <i class="pf-dot pf-dot--ok"></i>
                                    <span class="rv-cell-stack">
                                        <span>{{ __('Entregada') }} · {{ $delivery->delivered_at->format('d/m/Y') }}</span>
                                        <span class="pf-cell-muted">{{ $delivery->uploader?->name }}</span>
                                    </span>
                                @elseif ($row['due'])
                                    <i class="pf-dot pf-dot--warn"></i> {{ __('Pendiente') }}
                                @else
                                    <i class="pf-dot"></i> {{ __('No programada') }}
                                @endif
                            </span>
                            <span class="rv-actions">
                                @if ($delivery)
                                    <a class="pf-link" href="{{ route('revista-armas.entregas.download', $delivery) }}">{{ __('Ver PDF') }}</a>
                                @endif
                                <button type="button" class="pf-link" data-delivery-open data-user-id="{{ $fieldUser->id }}" data-user-name="{{ $fieldUser->name }}">
                                    {{ $delivery ? __('Reemplazar') : __('Subir PDF') }}
                                </button>
                                @if ($delivery)
                                    <button type="submit" form="delivery-remove-{{ $delivery->id }}" class="pf-link" style="color: var(--pf-lock)">{{ __('Retirar') }}</button>
                                @endif
                            </span>
                        </div>
                    @empty
                        <div class="pf-empty">{{ __('No hay usuarios de campo a su cargo. Cree uno en Usuarios.') }}</div>
                    @endforelse
                </div>

                @foreach ($rows as $row)
                    @if ($row['delivery'])
                        <form id="delivery-remove-{{ $row['delivery']->id }}" method="POST" action="{{ route('revista-armas.entregas.destroy', $row['delivery']) }}" data-confirm="{{ __('¿Retirar esta entrega?') }}" data-confirm-tone="danger" hidden>
                            @csrf
                            @method('DELETE')
                        </form>
                    @endif
                @endforeach
            </section>
        </div>
    </div>

    <div id="delivery-modal" class="pf-modal wd hidden" role="dialog" aria-modal="true" aria-labelledby="delivery-modal-title">
        <div class="pf-modal__backdrop" data-delivery-close></div>
        <form method="POST" action="{{ route('revista-armas.entregas.store') }}" enctype="multipart/form-data" class="pf pf-modal__dialog pf-modal__dialog--md">
            @csrf
            <input type="hidden" name="period" value="{{ $period }}">
            <input type="hidden" name="field_user_id" id="delivery-user-id">
            <div class="pf-modal__header">
                <h3 class="pf-modal__title" id="delivery-modal-title">{{ __('Subir revista recibida') }} <small id="delivery-user-name"></small></h3>
                <button type="button" class="pf-modal__close" data-delivery-close aria-label="{{ __('Cerrar') }}">&times;</button>
            </div>
            <div class="pf-modal__body">
                <p class="pf-modal__note">{{ __('Periodo') }}: {{ $periodOptions[$period] }}</p>
                <label class="grid gap-1">
                    <span class="pf-eyebrow">{{ __('Archivo PDF (máx. 20 MB)') }}</span>
                    <input type="file" name="pdf" accept="application/pdf,.pdf" class="pf-input" style="height:auto;padding:0.3rem 0.5rem;" required>
                </label>
                <p class="pf-modal__note">{{ __('Si ya había una entrega de este periodo, se reemplaza.') }}</p>
            </div>
            <div class="pf-modal__footer">
                <span></span>
                <span class="pf-modal__actions">
                    <button type="button" class="pf-btn" data-delivery-close>{{ __('Cancelar') }}</button>
                    <button type="submit" class="pf-btn pf-btn--primary">{{ __('Registrar entrega') }}</button>
                </span>
            </div>
        </form>
    </div>

    @push('scripts')
        <script>
            (() => {
                const modal = document.getElementById('delivery-modal');
                document.body.appendChild(modal);
                document.querySelectorAll('[data-delivery-open]').forEach((button) => {
                    button.addEventListener('click', () => {
                        document.getElementById('delivery-user-id').value = button.dataset.userId;
                        document.getElementById('delivery-user-name').textContent = button.dataset.userName;
                        modal.classList.remove('hidden');
                    });
                });
                document.querySelectorAll('[data-delivery-close]').forEach((node) => {
                    node.addEventListener('click', () => modal.classList.add('hidden'));
                });
                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape') modal.classList.add('hidden');
                });
            })();
        </script>
    @endpush
    @include('revista-armas.partials.help')
</x-app-layout>
