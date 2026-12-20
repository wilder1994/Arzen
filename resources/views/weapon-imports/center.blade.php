@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/cropperjs@1.6.2/dist/cropper.min.css">
    <style>
        .sj-paste-hint-zone { position: relative; }
        .sj-paste-proxy {
            position: absolute;
            inset: 0;
            z-index: 20;
            background: transparent;
            border: 0;
            color: transparent;
            caret-color: transparent;
            opacity: 0;
            font-size: 1px;
            line-height: 1;
            padding: 0;
            margin: 0;
            outline: none;
            user-select: none;
            -webkit-user-select: none;
            white-space: pre-wrap;
            word-break: break-word;
        }
        .sj-paste-proxy::selection { background: transparent; }
        .sj-pa-surface { transition: border-color 0.15s ease, background-color 0.15s ease; }
        .mass-import-progress { display: none; gap: 0.35rem; border: 1px solid var(--pf-line); border-radius: 5px; background: var(--pf-fill); margin-top: 0.5rem; padding: 0.5rem 0.6rem; }
        .mass-import-progress.is-visible { display: grid; }
        .mass-import-progress__top { display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; }
        .mass-import-progress__title { color: var(--pf-text); font-size: 0.71875rem; font-weight: 500; }
        .mass-import-progress__meta { color: var(--pf-text-3); font-size: 0.65625rem; font-weight: 500; white-space: nowrap; }
        .mass-import-progress__bar { width: 100%; height: 0.4rem; overflow: hidden; border-radius: 999px; background: rgba(148, 163, 184, 0.28); }
        .mass-import-progress__fill { height: 100%; width: 0%; border-radius: inherit; background: var(--pf-accent); transition: width 0.25s ease; }
        .mass-import-progress__fill.is-indeterminate { width: 35%; animation: mass-import-progress-slide 1.25s ease-in-out infinite; }
        .mass-import-progress__details { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 0.5rem; color: var(--pf-text-3); font-size: 0.65625rem; }

        @keyframes mass-import-progress-slide {
            0% { transform: translateX(-120%); }
            100% { transform: translateX(320%); }
        }
    </style>
@endpush

@push('scripts')
<script src="https://unpkg.com/cropperjs@1.6.2/dist/cropper.min.js"></script>
<script>
(() => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const input = document.getElementById('mass-import-document');
    const typeInput = document.getElementById('mass-import-type');
    const title = document.getElementById('mass-import-title');
    const copy = document.getElementById('mass-import-copy');
    const dropzoneTitle = document.getElementById('mass-import-dropzone-title');
    const dropzone = document.getElementById('mass-import-dropzone');
    const fileName = document.getElementById('mass-import-file-name');
    const submit = document.getElementById('mass-import-submit');
    const uploadModal = document.getElementById('mass-import-upload-modal');
    const uploadForm = document.getElementById('mass-import-upload-form');
    const uploadError = document.getElementById('mass-import-upload-error');
    const uploadProgress = document.getElementById('mass-import-upload-progress');
    const uploadProgressTitle = document.getElementById('mass-import-upload-progress-title');
    const uploadProgressMeta = document.getElementById('mass-import-upload-progress-meta');
    const uploadProgressFill = document.getElementById('mass-import-upload-progress-fill');
    const uploadDetailLeft = document.getElementById('mass-import-upload-progress-detail-left');
    const uploadDetailRight = document.getElementById('mass-import-upload-progress-detail-right');
    const clientFormat = document.getElementById('mass-import-client-format');
    const triggers = Array.from(document.querySelectorAll('[data-import-trigger]'));

    if (!input || !typeInput || !title || !copy || !dropzoneTitle || !dropzone || !fileName || !submit || !uploadModal || !uploadForm) {
        return;
    }

    const typeConfig = {
        weapon: {
            title: 'Subir documento de armas',
            copy: 'Use el formato de armas de Formatos. Acepta xlsx, csv o txt. Primero valida; después se ejecuta el lote.',
            dropzone: 'Arrastra el documento aqui',
        },
        client: {
            title: 'Subir clientes',
            copy: 'Use el formato de clientes de Formatos o el Excel de clientes de Zentra. Crea o actualiza el cliente.',
            dropzone: 'Arrastra el documento aquí',
        },
        worker: {
            title: 'Subir trabajadores',
            copy: 'Use el formato de trabajadores de Formatos o la plantilla de empleados de Zentra. La plantilla no pide cliente ni puesto; si el archivo trae esas columnas, se aplican.',
            dropzone: 'Arrastra el documento aquí',
        },
    };

    const formatDuration = (seconds) => {
        if (!seconds || seconds <= 0) return 'Calculando...';
        const mins = Math.floor(seconds / 60);
        const secs = Math.round(seconds % 60);
        if (mins <= 0) return `${secs}s`;
        if (secs <= 0) return `${mins}m`;
        return `${mins}m ${secs}s`;
    };

    const setUploadError = (message = '') => {
        if (!uploadError) return;
        uploadError.textContent = message;
        uploadError.classList.toggle('hidden', !message);
    };

    const setUploadProgress = ({ visible = false, title: progressTitle = 'Subiendo archivo...', percent = null, left = '', right = '', indeterminate = false }) => {
        uploadProgress?.classList.toggle('is-visible', visible);
        if (!uploadProgressFill || !uploadProgressTitle || !uploadProgressMeta || !uploadDetailLeft || !uploadDetailRight) return;
        uploadProgressTitle.textContent = progressTitle;
        uploadProgressMeta.textContent = percent === null ? '...' : `${percent}%`;
        uploadDetailLeft.textContent = left;
        uploadDetailRight.textContent = right;
        uploadProgressFill.classList.toggle('is-indeterminate', indeterminate);
        uploadProgressFill.style.width = percent === null ? '35%' : `${percent}%`;
    };

    const setFile = (file) => {
        if (!file) {
            input.value = '';
            fileName.textContent = '';
            submit.disabled = true;
            return;
        }

        const transfer = new DataTransfer();
        transfer.items.add(file);
        input.files = transfer.files;
        fileName.textContent = file.name;
        submit.disabled = false;
        setUploadError('');
    };

    const parseErrorMessage = (payload) => {
        if (!payload) return 'No se pudo procesar el archivo seleccionado.';
        if (payload.errors) {
            const firstKey = Object.keys(payload.errors)[0];
            if (firstKey && payload.errors[firstKey]?.length) return payload.errors[firstKey][0];
        }
        return payload.message || 'No se pudo procesar el archivo seleccionado.';
    };

    const applyType = (type) => {
        const normalizedType = Object.prototype.hasOwnProperty.call(typeConfig, type) ? type : 'weapon';
        const config = typeConfig[normalizedType];
        typeInput.value = normalizedType;
        title.textContent = config.title;
        copy.textContent = config.copy;
        dropzoneTitle.textContent = config.dropzone;
        clientFormat?.classList.toggle('hidden', normalizedType !== 'client');
    };

    triggers.forEach((trigger) => {
        trigger.addEventListener('click', () => {
            applyType(trigger.dataset.importType || 'weapon');
            setFile(null);
            setUploadError('');
            setUploadProgress({ visible: false });
        });
    });

    const openIntent = () => {
        const intent = new URLSearchParams(window.location.search).get('intent');
        if (intent === 'permit') {
            window.dispatchEvent(new CustomEvent('open-modal', { detail: 'permit-authenticated-upload' }));
            return;
        }
        if (intent === 'weapon' || intent === 'client' || intent === 'worker') {
            applyType(intent);
            window.dispatchEvent(new CustomEvent('open-modal', { detail: 'mass-import-upload' }));
        }
    };
    window.setTimeout(openIntent, 120);

    input.addEventListener('change', () => {
        const file = input.files && input.files[0] ? input.files[0] : null;
        setFile(file);
    });

    ['dragenter', 'dragover'].forEach((eventName) => {
        dropzone.addEventListener(eventName, (event) => {
            event.preventDefault();
            dropzone.classList.add('border-indigo-400', 'bg-indigo-50');
        });
    });

    ['dragleave', 'dragend', 'drop'].forEach((eventName) => {
        dropzone.addEventListener(eventName, (event) => {
            event.preventDefault();
            dropzone.classList.remove('border-indigo-400', 'bg-indigo-50');
        });
    });

    dropzone.addEventListener('drop', (event) => {
        const file = event.dataTransfer && event.dataTransfer.files ? event.dataTransfer.files[0] : null;
        if (file) {
            setFile(file);
        }
    });

    window.addEventListener('paste', (event) => {
        const isVisible = uploadModal.offsetParent !== null;
        if (!isVisible) return;
        const items = event.clipboardData ? Array.from(event.clipboardData.items || []) : [];
        const fileItem = items.find((item) => item.kind === 'file');
        const file = fileItem ? fileItem.getAsFile() : null;
        if (file) {
            event.preventDefault();
            setFile(file);
        }
    });

    uploadForm.addEventListener('submit', (event) => {
        event.preventDefault();
        const file = input.files && input.files[0] ? input.files[0] : null;
        if (!file) return;

        setUploadError('');
        submit.disabled = true;

        const xhr = new XMLHttpRequest();
        const startedAt = Date.now();
        xhr.open('POST', uploadForm.action);
        xhr.responseType = 'json';
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken);

        xhr.upload.addEventListener('progress', (progressEvent) => {
            if (!progressEvent.lengthComputable) {
                setUploadProgress({ visible: true, percent: null, left: 'Transferencia en curso', right: 'Calculando...', indeterminate: true });
                return;
            }

            const progress = Math.max(1, Math.min(100, Math.round((progressEvent.loaded / progressEvent.total) * 100)));
            const elapsedSeconds = Math.max(1, (Date.now() - startedAt) / 1000);
            const bytesPerSecond = progressEvent.loaded / elapsedSeconds;
            const remainingSeconds = bytesPerSecond > 0 ? (progressEvent.total - progressEvent.loaded) / bytesPerSecond : 0;
            setUploadProgress({ visible: true, percent: progress, left: file.name, right: `Faltan ${formatDuration(remainingSeconds)}` });
        });

        xhr.onerror = () => {
            submit.disabled = false;
            setUploadProgress({ visible: false });
            setUploadError('No se pudo subir el archivo. Verifica la conexion e intenta de nuevo.');
        };

        xhr.onload = () => {
            if (xhr.status >= 200 && xhr.status < 300) {
                setUploadProgress({ visible: true, title: 'Validando archivo...', percent: null, left: 'El documento ya fue cargado', right: 'Procesando previsualizacion...', indeterminate: true });
                const payload = xhr.response || {};
                window.location.href = payload.redirect_url || uploadForm.action;
                return;
            }

            submit.disabled = false;
            setUploadProgress({ visible: false });
            setUploadError(parseErrorMessage(xhr.response));
        };

        xhr.send(new FormData(uploadForm));
    });

    applyType(typeInput.value || 'weapon');
})();

(() => {
    const modalRoot = document.getElementById('permit-authenticated-upload-modal');
    if (!modalRoot) {
        return;
    }

    const kinds = ['porte', 'tenencia'];
    const roots = {};

    kinds.forEach((kind) => {
        roots[kind] = {
            kind,
            input: document.getElementById(`pa-input-${kind}`),
            img: document.getElementById(`pa-img-${kind}`),
            empty: document.getElementById(`pa-placeholder-${kind}`),
            btn: document.getElementById(`pa-btn-${kind}`),
            surface: document.querySelector(`[data-pa-surface="${kind}"]`),
            zone: document.querySelector(`[data-pa-zone="${kind}"]`),
            pasteProxy: document.getElementById(`pa-paste-proxy-${kind}`),
            _objUrl: null,
        };
    });

    let hoverKind = null;
    let pendingTarget = null;
    let editorCropper = null;
    let editorObjectUrl = null;

    const editorModal = document.getElementById('permit-auth-editor-modal');
    const editorImage = document.getElementById('permit-auth-editor-image');
    const editorClose = document.getElementById('permit-auth-editor-close');
    const editorCancel = document.getElementById('permit-auth-editor-cancel');
    const editorApply = document.getElementById('permit-auth-editor-apply');
    const editorRotateLeft = document.getElementById('permit-auth-editor-rotate-left');
    const editorRotateRight = document.getElementById('permit-auth-editor-rotate-right');
    const editorFineInput = document.getElementById('permit-auth-editor-rotate-fine');
    const editorFineValue = document.getElementById('permit-auth-editor-rotate-value');
    const editorReset = document.getElementById('permit-auth-editor-rotate-reset');

    let editorFineRotation = 0;

    const isPermitAuthModalVisible = () => {
        let el = modalRoot;
        while (el) {
            const st = el.style?.display;
            if (st === 'none') {
                return false;
            }
            const cs = window.getComputedStyle(el);
            if (cs.display === 'none' || cs.visibility === 'hidden' || cs.opacity === '0') {
                return false;
            }
            el = el.parentElement;
        }
        return true;
    };

    const syncFineUi = () => {
        if (editorFineInput) {
            editorFineInput.value = editorFineRotation.toString();
        }
        if (editorFineValue) {
            editorFineValue.textContent = `${editorFineRotation.toFixed(1)}°`;
        }
    };

    const closeEditor = () => {
        if (editorCropper) {
            editorCropper.destroy();
            editorCropper = null;
        }
        if (editorObjectUrl) {
            URL.revokeObjectURL(editorObjectUrl);
            editorObjectUrl = null;
        }
        if (editorImage) {
            editorImage.removeAttribute('src');
        }
        editorFineRotation = 0;
        syncFineUi();
        window.dispatchEvent(new CustomEvent('close-modal', { detail: 'permit-auth-editor' }));
    };

    const assignFileToZone = (cfg, file) => {
        if (!cfg?.input || !file || !file.type.startsWith('image/')) {
            return;
        }
        if (cfg._objUrl) {
            URL.revokeObjectURL(cfg._objUrl);
        }
        cfg._objUrl = URL.createObjectURL(file);
        const dt = new DataTransfer();
        dt.items.add(file);
        cfg.input.files = dt.files;
        if (cfg.img) {
            cfg.img.src = cfg._objUrl;
            cfg.img.classList.remove('hidden');
        }
        if (cfg.empty) {
            cfg.empty.classList.add('hidden');
        }
        if (cfg.btn) {
            cfg.btn.disabled = false;
        }
    };

    const openEditor = (cfg, file) => {
        if (!cfg || !file || !editorModal || !editorImage) {
            return;
        }
        if (!file.type.startsWith('image/')) {
            return;
        }
        pendingTarget = cfg;
        if (editorObjectUrl) {
            URL.revokeObjectURL(editorObjectUrl);
        }
        editorObjectUrl = URL.createObjectURL(file);
        editorImage.src = editorObjectUrl;
        window.dispatchEvent(new CustomEvent('open-modal', { detail: 'permit-auth-editor' }));
        editorFineRotation = 0;
        syncFineUi();

        if (editorCropper) {
            editorCropper.destroy();
        }

        editorCropper = new Cropper(editorImage, {
            viewMode: 0,
            autoCropArea: 1,
            toggleDragModeOnDblclick: false,
            responsive: true,
        });
    };

    kinds.forEach((kind) => {
        const cfg = roots[kind];
        if (!cfg.zone || !cfg.input || !cfg.surface) {
            return;
        }

        cfg.zone.addEventListener('mouseenter', () => {
            hoverKind = kind;
        });
        cfg.zone.addEventListener('mouseleave', () => {
            if (hoverKind === kind) {
                hoverKind = null;
            }
        });

        cfg.input.addEventListener('change', () => {
            const file = cfg.input.files && cfg.input.files[0] ? cfg.input.files[0] : null;
            if (file) {
                openEditor(cfg, file);
            }
        });

        ['dragenter', 'dragover'].forEach((eventName) => {
            cfg.surface.addEventListener(eventName, (event) => {
                event.preventDefault();
                cfg.surface.classList.add('border-indigo-400', 'bg-indigo-50');
            });
        });

        ['dragleave', 'dragend', 'drop'].forEach((eventName) => {
            cfg.surface.addEventListener(eventName, (event) => {
                event.preventDefault();
                cfg.surface.classList.remove('border-indigo-400', 'bg-indigo-50');
            });
        });

        cfg.surface.addEventListener('drop', (event) => {
            const file = event.dataTransfer?.files?.[0];
            if (file) {
                openEditor(cfg, file);
            }
        });

        if (cfg.pasteProxy) {
            cfg.zone.addEventListener('mouseenter', () => {
                hoverKind = kind;
            });
            cfg.zone.addEventListener('mouseleave', () => {
                if (hoverKind === kind) {
                    hoverKind = null;
                }
            });
            cfg.pasteProxy.addEventListener('focus', () => {
                hoverKind = kind;
            });
            cfg.pasteProxy.addEventListener('mousedown', (event) => {
                hoverKind = kind;
                if (event.button === 0) {
                    event.preventDefault();
                    cfg.input.click();
                }
            });
            cfg.pasteProxy.addEventListener('paste', (event) => {
                const items = Array.from(event.clipboardData?.items || []);
                const imageItem = items.find((item) => item.kind === 'file' && item.type.startsWith('image/'));
                const file = imageItem ? imageItem.getAsFile() : null;
                if (!file) {
                    return;
                }
                event.preventDefault();
                event.stopPropagation();
                openEditor(cfg, file);
                cfg.pasteProxy.textContent = '';
            });
        }
    });

    window.addEventListener('paste', (event) => {
        if (!isPermitAuthModalVisible() || !hoverKind || !roots[hoverKind]) {
            return;
        }
        const items = Array.from(event.clipboardData?.items || []);
        const imageItem = items.find((item) => item.kind === 'file' && item.type.startsWith('image/'));
        const file = imageItem ? imageItem.getAsFile() : null;
        if (!file) {
            return;
        }
        event.preventDefault();
        event.stopPropagation();
        openEditor(roots[hoverKind], file);
    });

    editorClose?.addEventListener('click', closeEditor);
    editorCancel?.addEventListener('click', closeEditor);
    editorApply?.addEventListener('click', () => {
        if (!editorCropper || !pendingTarget) {
            closeEditor();
            return;
        }

        editorCropper.getCroppedCanvas().toBlob((blob) => {
            if (!blob) {
                closeEditor();
                return;
            }
            const file = new File([blob], `permit_authenticated_${pendingTarget.kind}.jpg`, { type: blob.type || 'image/jpeg' });
            assignFileToZone(pendingTarget, file);
            closeEditor();
        }, 'image/jpeg', 0.92);
    });

    editorRotateLeft?.addEventListener('click', () => {
        if (!editorCropper) return;
        if (editorFineRotation !== 0) {
            editorCropper.rotate(-editorFineRotation);
            editorFineRotation = 0;
            syncFineUi();
        }
        editorCropper.rotate(-90);
    });

    editorRotateRight?.addEventListener('click', () => {
        if (!editorCropper) return;
        if (editorFineRotation !== 0) {
            editorCropper.rotate(-editorFineRotation);
            editorFineRotation = 0;
            syncFineUi();
        }
        editorCropper.rotate(90);
    });

    editorFineInput?.addEventListener('input', () => {
        if (!editorCropper) return;
        const next = Number.parseFloat(editorFineInput.value || '0') || 0;
        const diff = next - editorFineRotation;
        editorFineRotation = next;
        if (diff !== 0) {
            editorCropper.rotate(diff);
        }
        syncFineUi();
    });

    editorReset?.addEventListener('click', () => {
        if (editorCropper) {
            editorCropper.reset();
        }
        editorFineRotation = 0;
        syncFineUi();
    });
})();
</script>
@endpush

<x-app-layout header-compact>
    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <h2>{{ __('Cargas masivas') }}</h2>
                <span class="pf-head__sub">{{ __('Suba el formato diligenciado de armas, clientes o trabajadores.') }}</span>
            </div>
            <div class="pf-keystats">
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value" id="imports-count">{{ $countLabel }}</span>
                </span>
            </div>
        </div>
    </x-slot>

    @php
        $selectedType = old('type', \App\Models\WeaponImportBatch::TYPE_WEAPON);
        $search = $search ?? '';
    @endphp

    <div class="imports-page py-2">
        <div class="sj-page-shell sj-page-shell--wide">
            <section class="pf wd">
                @if (session('status'))
                    <div class="wd-flash wd-flash--ok" role="status"><p>{{ session('status') }}</p></div>
                @endif
                @if ($errors->has('batch'))
                    <div class="wd-flash wd-flash--danger" role="alert"><p>{{ $errors->first('batch') }}</p></div>
                @endif

                @php($permitAuthTemplates = $permitAuthTemplates ?? collect())

                <div class="pf-toolbar imports-toolbar">
                    <label class="pf-search imports-toolbar__search">
                        <svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="7" cy="7" r="4.5"/><path d="m10.5 10.5 3 3" stroke-linecap="round"/></svg>
                        <input
                            id="imports-search"
                            type="search"
                            name="q"
                            value="{{ $search }}"
                            placeholder="{{ __('Archivo o tipo') }}"
                            aria-label="{{ __('Buscar lote') }}"
                            autocomplete="off"
                        >
                    </label>
                    <button type="button" id="imports-search-clear" class="pf-link" @if ($search === '') hidden @endif>{{ __('Limpiar') }}</button>
                    <span class="pf-toolbar__spacer"></span>
                    <a href="{{ route('formatos.index') }}" class="pf-btn">{{ __('Formatos') }}</a>
                    <button type="button" x-data="" x-on:click.prevent="$dispatch('open-modal', 'permit-authenticated-upload')" class="pf-btn">{{ __('Cargar autenticación') }}</button>
                    <button type="button" data-import-trigger data-import-type="client" x-data="" x-on:click.prevent="$dispatch('open-modal', 'mass-import-upload')" class="pf-btn">{{ __('Subir clientes') }}</button>
                    <button type="button" data-import-trigger data-import-type="worker" x-data="" x-on:click.prevent="$dispatch('open-modal', 'mass-import-upload')" class="pf-btn">{{ __('Subir trabajadores') }}</button>
                    <button type="button" data-import-trigger data-import-type="weapon" x-data="" x-on:click.prevent="$dispatch('open-modal', 'mass-import-upload')" class="pf-btn pf-btn--primary">{{ __('Subir armas') }}</button>
                </div>

                <div id="imports-results">
                    @include('weapon-imports.partials.index_results', ['batches' => $batches, 'search' => $search])
                </div>
            </section>
        </div>
    </div>

    @include('weapon-imports.partials.help')

    <x-modal name="permit-authenticated-upload" :show="$errors->has('photo')" maxWidth="5xl" variant="pf" focusable>
        <div id="permit-authenticated-upload-modal" class="imports-modal">
            <div class="pf-modal__header">
                <div>
                    <h3 class="pf-modal__title">{{ __('Permiso autenticado global') }}</h3>
                    <p class="pf-cell-muted">{{ __('Porte y tenencia para todo el sistema. Se muestran en la ficha según el tipo de permiso del arma.') }}</p>
                </div>
                <button type="button" class="pf-modal__close" x-data="" x-on:click.prevent="$dispatch('close-modal', 'permit-authenticated-upload')" aria-label="{{ __('Cerrar') }}">&times;</button>
            </div>

            @if ($errors->has('photo'))
                <div class="wd-flash wd-flash--danger" role="alert"><p>{{ $errors->first('photo') }}</p></div>
            @endif

            <div class="imports-auth-grid">
                @foreach (['porte' => __('Porte'), 'tenencia' => __('Tenencia')] as $kind => $label)
                    @php($tpl = $permitAuthTemplates->get($kind))
                    @php($hasFile = (bool) ($tpl?->file))
                    <div class="imports-auth-card sj-paste-hint-zone">
                        <form id="pa-form-{{ $kind }}" method="POST" action="{{ route('weapon-imports.permit-authenticated.update', $kind) }}" enctype="multipart/form-data">
                            @csrf
                            <div class="imports-auth-card__head">
                                <span>{{ $label }}</span>
                                @if ($hasFile && $tpl?->updated_at)
                                    <span class="pf-cell-muted">{{ __('Actualizado :fecha', ['fecha' => $tpl->updated_at->format('d/m/Y H:i')]) }}</span>
                                @endif
                            </div>

                            <div class="sj-paste-hint-zone" data-pa-zone="{{ $kind }}" tabindex="0">
                                <div id="pa-paste-proxy-{{ $kind }}" class="sj-paste-proxy" contenteditable="true" spellcheck="false"></div>
                                <label for="pa-input-{{ $kind }}" class="block cursor-pointer">
                                    <input id="pa-input-{{ $kind }}" name="photo" type="file" accept="image/*" class="hidden">
                                    <div data-pa-surface="{{ $kind }}" class="sj-pa-surface imports-auth-surface">
                                        <img
                                            id="pa-img-{{ $kind }}"
                                            src="{{ $hasFile ? route('authenticated-permit-images.show', ['permit_kind' => $kind]) : '' }}"
                                            alt=""
                                            class="{{ $hasFile ? 'block' : 'hidden' }} relative z-0 h-full w-full object-contain p-2"
                                        >
                                        <div
                                            id="pa-placeholder-{{ $kind }}"
                                            class="{{ $hasFile ? 'hidden' : 'flex' }} pointer-events-none relative z-0 min-h-[7rem] w-full flex-col items-center justify-center px-3 text-center"
                                        >
                                            <span>{{ __('Toca para elegir imagen') }}</span>
                                            <span class="pf-cell-muted">{{ __('Arrastra, suelta o pega') }}</span>
                                        </div>
                                    </div>
                                </label>
                            </div>

                            <button type="submit" id="pa-btn-{{ $kind }}" disabled class="pf-btn pf-btn--primary">
                                {{ __('Guardar imagen') }}
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>

            <div class="pf-modal__footer">
                <button type="button" class="pf-btn" x-data="" x-on:click.prevent="$dispatch('close-modal', 'permit-authenticated-upload')">{{ __('Listo') }}</button>
            </div>
        </div>
    </x-modal>

    <x-modal name="permit-auth-editor" :show="false" maxWidth="4xl" variant="pf" focusable>
        <div id="permit-auth-editor-modal" class="imports-modal">
            <div class="pf-modal__header">
                <h3 class="pf-modal__title">{{ __('Editar imagen') }}</h3>
                <button id="permit-auth-editor-close" type="button" class="pf-modal__close" aria-label="{{ __('Cerrar') }}">&times;</button>
            </div>
            <div class="imports-editor-stage">
                <img id="permit-auth-editor-image" alt="Editor" class="block max-h-none max-w-none" />
            </div>
            <div class="imports-editor-bar">
                <div class="imports-editor-bar__tools">
                    <button id="permit-auth-editor-rotate-left" type="button" class="pf-btn">{{ __('Girar izquierda') }}</button>
                    <button id="permit-auth-editor-rotate-right" type="button" class="pf-btn">{{ __('Girar derecha') }}</button>
                    <span class="pf-cell-muted">{{ __('Ajuste fino') }}</span>
                    <input id="permit-auth-editor-rotate-fine" type="range" min="-10" max="10" step="0.1" value="0">
                    <span id="permit-auth-editor-rotate-value" class="pf-cell-muted">0.0°</span>
                    <button id="permit-auth-editor-rotate-reset" type="button" class="pf-btn">{{ __('Restablecer') }}</button>
                </div>
                <div class="imports-editor-bar__actions">
                    <button id="permit-auth-editor-cancel" type="button" class="pf-btn">{{ __('Cancelar') }}</button>
                    <button id="permit-auth-editor-apply" type="button" class="pf-btn pf-btn--primary">{{ __('Guardar') }}</button>
                </div>
            </div>
        </div>
    </x-modal>

    <x-modal name="mass-import-upload" :show="$errors->has('document')" maxWidth="2xl" variant="pf" focusable>
        <div id="mass-import-upload-modal" class="imports-modal">
            <div class="pf-modal__header">
                <div>
                    <h3 id="mass-import-title" class="pf-modal__title">Subir documento de armas</h3>
                    <p id="mass-import-copy" class="pf-cell-muted">Use el formato de armas de Formatos. Acepta xlsx, csv o txt. Primero valida; después se ejecuta el lote.</p>
                </div>
                <button type="button" class="pf-modal__close" x-data="" x-on:click.prevent="$dispatch('close-modal', 'mass-import-upload')" aria-label="{{ __('Cerrar') }}">&times;</button>
            </div>

            <form id="mass-import-upload-form" method="POST" action="{{ route('weapon-imports.preview') }}" enctype="multipart/form-data">
                @csrf
                <input id="mass-import-type" type="hidden" name="type" value="{{ $selectedType }}">
                <input id="mass-import-document" type="file" name="document" accept=".xlsx,.csv,.txt" class="hidden" required>

                <label for="mass-import-document" id="mass-import-dropzone" class="imports-dropzone">
                    <div id="mass-import-dropzone-title">{{ __('Arrastra el documento aqui') }}</div>
                    <p class="pf-cell-muted">{{ __('También puede pegar el archivo con Ctrl + V o seleccionarlo.') }}</p>
                    <span class="pf-btn">{{ __('Seleccionar de este equipo') }}</span>
                    <div id="mass-import-file-name" class="imports-dropzone__file"></div>
                </label>

                <div id="mass-import-upload-error" class="hidden wd-flash wd-flash--danger"></div>

                <div id="mass-import-upload-progress" class="mass-import-progress" aria-live="polite">
                    <div class="mass-import-progress__top">
                        <div id="mass-import-upload-progress-title" class="mass-import-progress__title">Subiendo archivo...</div>
                        <div id="mass-import-upload-progress-meta" class="mass-import-progress__meta">0%</div>
                    </div>
                    <div class="mass-import-progress__bar">
                        <div id="mass-import-upload-progress-fill" class="mass-import-progress__fill"></div>
                    </div>
                    <div class="mass-import-progress__details">
                        <span id="mass-import-upload-progress-detail-left">Esperando archivo</span>
                        <span id="mass-import-upload-progress-detail-right"></span>
                    </div>
                </div>

                <x-input-error :messages="$errors->get('document')" class="mt-2" />

                <div id="mass-import-client-format" class="hidden imports-format-hint">
                    <div>{{ __('Columnas del formato de clientes') }}</div>
                    <p class="pf-cell-muted">{{ __('Obligatorios: Nombre comercial y Número documento. También acepta el Excel de clientes de Zentra.') }}</p>
                    <div class="imports-format-hint__cols">
                        <span>Tipo de cliente</span>
                        <span>Nombre comercial</span>
                        <span>Razón social</span>
                        <span>Tipo documento</span>
                        <span>Número documento</span>
                        <span>Email</span>
                        <span>Teléfono</span>
                        <span>Representante</span>
                        <span>Email representante</span>
                        <span>Tipo de estructura</span>
                        <span>Dirección</span>
                        <span>Ciudad</span>
                        <span>Departamento</span>
                    </div>
                </div>

                <div class="pf-modal__footer">
                    <button type="button" class="pf-btn" x-data="" x-on:click.prevent="$dispatch('close-modal', 'mass-import-upload')">{{ __('Cancelar') }}</button>
                    <button type="submit" id="mass-import-submit" class="pf-btn pf-btn--primary" disabled>{{ __('Subir') }}</button>
                </div>
            </form>
        </div>
    </x-modal>

    @push('scripts')
        <script>
            (() => {
                const input = document.getElementById('imports-search');
                const clearButton = document.getElementById('imports-search-clear');
                const results = document.getElementById('imports-results');
                const count = document.getElementById('imports-count');
                if (!input || !clearButton || !results || !count) {
                    return;
                }

                const syncClear = () => {
                    clearButton.hidden = input.value.trim() === '';
                };

                const updateList = async (url) => {
                    const response = await fetch(url, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
                    });
                    if (!response.ok) {
                        return;
                    }
                    const data = await response.json();
                    results.innerHTML = data.results;
                    if (data.countLabel) {
                        count.textContent = data.countLabel;
                    }
                };

                let timer = null;
                input.addEventListener('input', () => {
                    syncClear();
                    const url = new URL(window.location.href);
                    const query = input.value.trim();
                    url.search = '';
                    if (query !== '') {
                        url.searchParams.set('q', query);
                    }
                    window.history.replaceState({}, '', url.toString());
                    if (timer) {
                        clearTimeout(timer);
                    }
                    timer = setTimeout(() => updateList(url.toString()), 300);
                });

                clearButton.addEventListener('click', () => {
                    input.value = '';
                    input.dispatchEvent(new Event('input'));
                    input.focus();
                });
            })();
        </script>
    @endpush
</x-app-layout>
