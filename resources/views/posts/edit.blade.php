<x-app-layout header-compact>
    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <a href="{{ route('posts.index') }}" class="pf-head__back">&larr; {{ __('Puestos') }}</a>
                <h2>{{ __('Editar puesto') }}</h2>
                <span class="pf-head__sub">{{ $post->name }} · {{ $post->installation?->name }}</span>
            </div>
        </div>
    </x-slot>

    <div class="posts-page py-2">
        <div class="sj-page-shell sj-page-shell--wide">
            <div class="pf wd uf">
                @if ($errors->any())
                    <div class="wd-flash wd-flash--danger" role="alert"><p>{{ $errors->first() }}</p></div>
                @endif
                <form method="POST" action="{{ route('posts.update', $post) }}">
                    @csrf
                    @method('PUT')
                    @include('posts.partials.form', ['post' => $post])
                    <div class="uf-actions">
                        <a href="{{ route('posts.index') }}" class="pf-btn">{{ __('Cancelar') }}</a>
                        <button type="submit" class="pf-btn pf-btn--primary">{{ __('Guardar cambios') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @include('posts.partials.help')
</x-app-layout>
