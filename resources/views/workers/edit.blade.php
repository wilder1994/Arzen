<x-app-layout header-compact>
    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <a href="{{ route('workers.index') }}" class="pf-head__back">&larr; {{ __('Trabajadores') }}</a>
                <h2>{{ __('Editar trabajador') }}</h2>
                <span class="pf-head__sub">{{ $worker->name }} · {{ $worker->positionLabel() }}</span>
            </div>
        </div>
    </x-slot>

    <div class="workers-page py-2">
        <div class="sj-page-shell sj-page-shell--wide">
            <div class="pf wd uf">
                @if ($errors->any())
                    <div class="wd-flash wd-flash--danger" role="alert"><p>{{ $errors->first() }}</p></div>
                @endif
                <form method="POST" action="{{ route('workers.update', $worker) }}">
                    @csrf
                    @method('PUT')
                    @include('workers.partials.form', ['worker' => $worker])
                    <div class="uf-actions">
                        <a href="{{ route('workers.index') }}" class="pf-btn">{{ __('Cancelar') }}</a>
                        <button type="submit" class="pf-btn pf-btn--primary">{{ __('Guardar cambios') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @include('workers.partials.help')
</x-app-layout>
