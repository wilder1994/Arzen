<x-app-layout>
    <x-slot name="header">
        <div class="sj-section-header">
            <div class="sj-section-header__main">
                <h2 class="sj-section-header__title">{{ __('Proveedores') }}</h2>
                <p class="sj-section-header__subtitle">{{ __('Armeros y demás proveedores. El armero se asigna a los responsables que pueden enviarle armas.') }}</p>
            </div>
            <div class="sj-section-header__actions">
                <span class="sj-list-header__count">{{ $suppliers->count() }} {{ $suppliers->count() === 1 ? __('proveedor') : __('proveedores') }}</span>
                @if (auth()->user()->canManageModule('posts'))
                    <a href="{{ route('suppliers.create') }}" class="sj-ui-btn sj-ui-btn--primary">{{ __('Nuevo proveedor') }}</a>
                @endif
            </div>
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

            <div class="sj-table-wrap">
                <table class="sj-table sj-table--align-left sj-table--compact sj-user-list">
                    <thead>
                        <tr>
                            <th class="sj-col-grow">{{ __('Proveedor') }}</th>
                            <th>{{ __('Tipo') }}</th>
                            <th>{{ __('NIT') }}</th>
                            <th>{{ __('Contacto') }}</th>
                            <th>{{ __('Estado') }}</th>
                            <th class="sj-col-actions">{{ __('Acciones') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($suppliers as $supplier)
                            <tr @class(['sj-archived-row' => $supplier->isArchived()])>
                                <td class="sj-col-grow">
                                    <div class="sj-client-row__lead">
                                        <a class="sj-ui-link" href="{{ route('suppliers.show', $supplier) }}">{{ $supplier->name }}</a>
                                        @if ($supplier->isArchived())
                                            <span class="sj-chip">{{ __('Archivado') }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td>{{ $supplier->typeLabel() }}</td>
                                <td>{{ $supplier->nit ?: '—' }}</td>
                                <td>{{ $supplier->contact_name ?: '—' }}</td>
                                <td>{{ $supplier->isArchived() ? __('Archivado') : __('Activo') }}</td>
                                <td class="sj-col-actions">
                                    <a class="sj-ui-link" href="{{ route('suppliers.show', $supplier) }}">{{ __('Ver') }}</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">{{ __('Aún no hay proveedores.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
