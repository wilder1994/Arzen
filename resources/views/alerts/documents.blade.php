@push('styles')
    <style>
        .sj-page-header { position: sticky; top: 4rem; z-index: 1100; }
        .alerts-toolbar-shell { margin: 0 auto; max-width: none; width: 100%; }
        .alerts-toolbar { display: flex; flex-direction: column; gap: 1rem; width: 100%; }
        .alerts-toolbar__top { display: grid; align-items: center; column-gap: 2.5rem; grid-template-columns: minmax(18rem, 1fr) auto minmax(7rem, 1fr); }
        .alerts-toolbar__title { margin: 0; color: #111827; white-space: nowrap; }
        .alerts-toolbar__center, .alerts-toolbar__bottom { display: flex; justify-content: center; min-width: 0; }
        .alerts-toolbar__filters, .alerts-toolbar__bottom-group { display: flex; align-items: center; justify-content: center; gap: 1rem; min-width: 0; }
        .alerts-toolbar__filters { gap: 0.75rem; width: max-content; margin: 0 !important; }
        .alerts-toolbar__filters label, .alerts-period-picker__label, .alerts-toolbar__back { color: #374151; font-size: var(--sj-fs-lg); font-weight: 600; line-height: 1; white-space: nowrap; }
        .alerts-toolbar__back { color: #6b7280; justify-self: end; }
        .alerts-toolbar__filters input, .alerts-toolbar__filters button, .alerts-toolbar__filters a, .alerts-toolbar__download, .alerts-toolbar__preview { height: var(--sj-ui-control-height); border-radius: 0.55rem; font-size: var(--sj-fs-lg); margin-top: 0 !important; box-sizing: border-box; }
        .alerts-period-picker { position: relative; z-index: 1200; }
        .alerts-period-picker__toggle { display: inline-flex; align-items: center; justify-content: space-between; gap: 0.65rem; min-width: 14.5rem; max-width: 20rem; padding: 0 0.9rem; border: 1px solid #cbd5e1; background: #fff; color: #111827; font-weight: 600; cursor: pointer; text-align: left; }
        .alerts-period-picker__toggle:hover { border-color: #0b6fb6; }
        .alerts-period-picker__toggle[aria-expanded="true"] { border-color: #0b6fb6; box-shadow: 0 0 0 3px rgba(11, 111, 182, 0.15); }
        .alerts-period-picker__toggle.has-selection { border-color: #93c5fd; background: #f8fbff; }
        .alerts-period-picker__summary { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: var(--sj-fs-md); }
        .alerts-period-picker__chevron { flex-shrink: 0; width: 1rem; height: 1rem; color: #64748b; transition: transform .18s ease; }
        .alerts-period-picker__toggle[aria-expanded="true"] .alerts-period-picker__chevron { transform: rotate(180deg); color: #0b6fb6; }
        .alerts-period-panel { position: absolute; top: calc(100% + 0.45rem); left: 0; width: min(22rem, calc(100vw - 2rem)); padding: 0.85rem; border: 1px solid #dbe5f1; border-radius: 0.75rem; background: #fff; box-shadow: 0 18px 40px rgba(15, 23, 42, 0.14); }
        .alerts-period-panel.hidden { display: none; }
        .alerts-period-panel__header { display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; margin-bottom: 0.75rem; }
        .alerts-period-panel__year { flex: 1; text-align: center; color: #0f172a; font-size: var(--sj-fs-lg); font-weight: 800; letter-spacing: -0.02em; }
        .alerts-period-panel__nav { display: inline-flex; align-items: center; justify-content: center; width: 2.1rem; height: 2.1rem; padding: 0; border: 1px solid #cbd5e1; border-radius: 0.45rem; background: #fff; color: #334155; font-size: var(--sj-fs-lg); font-weight: 700; cursor: pointer; }
        .alerts-period-panel__nav:hover { border-color: #0b6fb6; color: #0b6fb6; }
        .alerts-period-panel__grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.45rem; }
        .alerts-period-month { display: flex; align-items: center; gap: 0.4rem; padding: 0.45rem 0.5rem; border: 1px solid #e2e8f0; border-radius: 0.5rem; background: #f8fafc; color: #334155; font-size: var(--sj-fs-sm); font-weight: 600; cursor: pointer; user-select: none; transition: border-color .15s ease, background .15s ease, color .15s ease; }
        .alerts-period-month:hover { border-color: #93c5fd; background: #eff6ff; }
        .alerts-period-month.is-checked { border-color: #0b6fb6; background: #eff6ff; color: #0b6fb6; }
        .alerts-period-month input { width: 0.95rem; height: 0.95rem; margin: 0; accent-color: #0b6fb6; cursor: pointer; }
        .alerts-period-panel__footer { display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; margin-top: 0.75rem; padding-top: 0.75rem; border-top: 1px solid #e2e8f0; }
        .alerts-period-panel__hint { color: #64748b; font-size: var(--sj-fs-sm); font-weight: 600; line-height: 1.3; }
        .alerts-period-panel__clear { padding: 0.35rem 0.65rem; border: none; border-radius: 0.45rem; background: transparent; color: #0b6fb6; font-size: var(--sj-fs-sm); font-weight: 700; cursor: pointer; }
        .alerts-period-panel__clear:hover { background: #eff6ff; }
        .alerts-toolbar__filters button, .alerts-toolbar__filters a { display: inline-flex; align-items: center; justify-content: center; padding: 0 1rem; border: 1px solid #cbd5e1; background: #fff; color: #374151; font-weight: 600; text-decoration: none; }
        .alerts-toolbar__download { display: inline-flex; align-items: center; justify-content: center; min-width: 11rem; padding: 0 1.15rem; border: none; background: #cbd5e1; color: #fff; font-weight: 700; white-space: nowrap; transition: background .18s ease, box-shadow .18s ease, transform .18s ease; }
        .alerts-toolbar__download.is-ready { background: #0b6fb6; box-shadow: 0 10px 22px rgba(11, 111, 182, 0.24); }
        .alerts-toolbar__download.is-ready:hover { background: #085a93; transform: translateY(-1px); }
        .alerts-toolbar__download:hover:not(:disabled) { background: #94a3b8; }
        .alerts-toolbar__download:disabled { cursor: not-allowed; opacity: 1; }
        .alerts-toolbar__preview { display: inline-flex; align-items: center; justify-content: center; width: 3.1rem; min-width: 3.1rem; padding: 0; overflow: hidden; border: 1px solid #cbd5e1; background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%); color: #94a3b8; transition: background .18s ease, border-color .18s ease, color .18s ease, transform .18s ease, box-shadow .18s ease; }
        .alerts-toolbar__preview img { width: 2.7rem; height: 2.7rem; object-fit: contain; display: block; transform: scale(1.42); transform-origin: center; transition: transform .18s ease, opacity .18s ease; opacity: .86; }
        .alerts-toolbar__preview.is-ready { border-color: #0b6fb6; background: linear-gradient(180deg, #18a3db 0%, #0b6fb6 100%); color: #ffffff; box-shadow: 0 10px 22px rgba(11, 111, 182, 0.28); }
        .alerts-toolbar__preview.is-ready img { opacity: 1; transform: scale(1.55); }
        .alerts-toolbar__preview.is-ready:hover { background: linear-gradient(180deg, #1393c6 0%, #085a93 100%); color: #ffffff; transform: translateY(-1px); }
        .alerts-toolbar__preview:disabled { cursor: not-allowed; color: #b6c1d1; background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%); opacity: 1; }
        .alerts-toolbar__preview:disabled img { opacity: .4; transform: scale(1.35); }
        .alerts-preview-modal[hidden] { display: none !important; }
        .alerts-preview-modal { position: fixed; inset: 0; z-index: 4000; display: flex; align-items: center; justify-content: center; padding: 1.25rem; }
        .alerts-preview-modal__backdrop { position: absolute; inset: 0; background: rgba(15, 23, 42, 0.55); border: 0; }
        .alerts-preview-modal__panel { position: relative; display: flex; flex-direction: column; width: min(980px, 100%); height: min(92vh, 1100px); background: #fff; border-radius: 0.9rem; overflow: hidden; box-shadow: 0 24px 48px rgba(15, 23, 42, 0.28); }
        .alerts-preview-modal__bar { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 0.7rem 0.9rem; border-bottom: 1px solid #e2e8f0; }
        .alerts-preview-modal__title { margin: 0; font-size: 0.95rem; font-weight: 700; color: #0f172a; }
        .alerts-preview-modal__close { border: 0; background: transparent; color: #334155; font-weight: 600; cursor: pointer; }
        .alerts-preview-modal__frame { flex: 1 1 auto; width: 100%; border: 0; background: #f8fafc; }
        .alerts-preview-modal__status { margin: 0; padding: 2rem 1.5rem; color: #475569; text-align: center; }
        .alerts-toolbar__bottom-group { width: min(100%, 43rem); }
        .alerts-toolbar__search { flex: 1 1 31rem; min-width: 0; }
        .alerts-toolbar__search input { width: 100%; height: var(--sj-ui-control-height); padding: 0 0.9rem; border: 1px solid #cbd5e1; border-radius: 0.55rem; font-size: var(--sj-fs-lg); color: #374151; }
        .alerts-toolbar__count { min-width: 9.5rem; color: #111827; font-size: var(--sj-fs-lg); font-weight: 700; line-height: 1; text-align: center; white-space: nowrap; }
        .alerts-overview { display: grid; gap: 1rem; grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .alerts-card { display: flex; flex-direction: column; gap: 0.8rem; padding: 1.2rem; border: 1px solid #dbe5f1; border-radius: 1rem; background: #fff; box-shadow: 0 14px 30px rgba(15, 23, 42, 0.08); text-align: left; transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease; }
        .alerts-card:hover { transform: translateY(-1px); box-shadow: 0 18px 34px rgba(15, 23, 42, 0.12); }
        .alerts-card--expired:hover { border-color: #fca5a5; }
        .alerts-card--expiring:hover { border-color: #fcd34d; }
        .alerts-card--safe:hover { border-color: #86efac; }
        .alerts-card__eyebrow { color: #64748b; font-size: var(--sj-fs-sm); font-weight: 700; letter-spacing: .06em; text-transform: uppercase; }
        .alerts-card__count { color: #0f172a; font-size: 2rem; font-weight: 800; line-height: 1; letter-spacing: -.03em; }
        .alerts-card__title { color: #111827; font-size: var(--sj-fs-lg); font-weight: 700; line-height: 1.2; }
        .alerts-card__subtitle { min-height: 2.6rem; color: #64748b; font-size: var(--sj-fs-md); line-height: 1.4; }
        .alerts-card__action { color: #0b6fb6; font-size: var(--sj-fs-md); font-weight: 700; }
        .alerts-modal-layer { position: fixed; inset: var(--alerts-modal-top, 12rem) 0 0; z-index: 1050; }
        .alerts-modal-layer.hidden, .alerts-modal-panel.hidden { display: none; }
        .alerts-modal-backdrop { position: absolute; inset: 0; width: 100%; border: none; background: rgba(15, 23, 42, 0.22); }
        .alerts-modal-wrap { position: relative; height: 100%; max-width: 77rem; margin: 0 auto; padding: 1rem 1rem 1.25rem; }
        .alerts-modal-panel { display: flex; flex-direction: column; height: 100%; overflow: hidden; border: 1px solid #dbe5f1; border-radius: 1rem; background: #fff; box-shadow: 0 22px 55px rgba(15, 23, 42, 0.16); }
        .alerts-modal-panel__header { display: flex; justify-content: space-between; gap: 1rem; align-items: flex-start; padding: 1rem 1.15rem; border-bottom: 1px solid #e2e8f0; }
        .alerts-modal-panel__title { margin: 0; color: #0f172a; font-size: var(--sj-fs-lg); font-weight: 800; line-height: 1.1; }
        .alerts-modal-panel__subtitle { margin-top: .4rem; color: #64748b; font-size: var(--sj-fs-md); }
        .alerts-modal-panel__header-actions { display: flex; align-items: center; gap: .9rem; }
        .alerts-modal-panel__close { display: inline-flex; align-items: center; justify-content: center; min-width: 2.35rem; height: var(--sj-ui-control-height-sm); padding: 0 .85rem; border: 1px solid #cbd5e1; border-radius: 999px; background: #fff; color: #475569; font-weight: 700; }
        .alerts-modal-panel__body { flex: 1 1 auto; overflow: auto; padding: 1rem 1.15rem 1.2rem; }
        .alerts-modal-panel__toggle { display: inline-flex; align-items: center; gap: .55rem; color: #334155; font-size: var(--sj-fs-md); font-weight: 600; }
        .alerts-modal-panel__toggle input { width: 1rem; height: 1rem; border-radius: .25rem; }
        .alerts-modal-panel__toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: .75rem 1.25rem; margin-top: .5rem; }
        .alerts-modal-panel__count { font-size: var(--sj-fs-md); font-weight: 700; color: #334155; }
        .alerts-modal-panel__clear-filters { padding: 0.35rem 0.7rem; border: 1px solid #cbd5e1; border-radius: 0.45rem; background: #fff; color: #0b6fb6; font-size: var(--sj-fs-sm); font-weight: 700; cursor: pointer; }
        .alerts-modal-panel__clear-filters:hover { background: #eff6ff; border-color: #93c5fd; }
        .alerts-modal-panel__clear-filters.hidden { display: none; }
        .alerts-table-head th { position: sticky; top: 0; z-index: 15; background: #0b3d6e; }
        .alerts-col-filter-th { vertical-align: middle; }
        .alerts-col-filter { display: flex; align-items: center; justify-content: space-between; gap: 0.35rem; min-width: 0; }
        .alerts-col-filter__label { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: var(--sj-fs-xs); letter-spacing: 0.04em; }
        .alerts-col-filter__trigger { display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; width: 1.65rem; height: 1.65rem; padding: 0; border: 1px solid rgba(255, 255, 255, 0.35); border-radius: 0.35rem; background: rgba(255, 255, 255, 0.08); color: rgba(255, 255, 255, 0.85); cursor: pointer; transition: background .15s ease, border-color .15s ease, color .15s ease; }
        .alerts-col-filter__trigger:hover { background: rgba(255, 255, 255, 0.18); border-color: rgba(255, 255, 255, 0.55); color: #fff; }
        .alerts-col-filter__trigger.is-active { background: #eff6ff; border-color: #38bdf8; color: #0b6fb6; box-shadow: 0 0 0 2px rgba(56, 189, 248, 0.35); }
        .alerts-col-filter__trigger[aria-expanded="true"] { background: #eff6ff; border-color: #38bdf8; color: #0b6fb6; }
        .alerts-col-filter__icon { width: 0.85rem; height: 0.85rem; }
        #alerts-column-filter-popover { position: fixed; z-index: 1200; display: flex; flex-direction: column; max-height: min(22rem, calc(100vh - 8rem)); padding: 0.65rem; border: 1px solid #dbe5f1; border-radius: 0.65rem; background: #fff; box-shadow: 0 18px 40px rgba(15, 23, 42, 0.18); }
        #alerts-column-filter-popover.hidden { display: none; }
        .alerts-col-filter-popover__search { width: 100%; margin-bottom: 0.55rem; padding: 0.45rem 0.6rem; border: 1px solid #cbd5e1; border-radius: 0.45rem; font-size: var(--sj-fs-md); color: #334155; }
        .alerts-col-filter-popover__actions { display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; margin-bottom: 0.45rem; padding-bottom: 0.45rem; border-bottom: 1px solid #e2e8f0; }
        .alerts-col-filter-popover__actions button { padding: 0.2rem 0.35rem; border: none; border-radius: 0.35rem; background: transparent; color: #0b6fb6; font-size: var(--sj-fs-sm); font-weight: 700; cursor: pointer; }
        .alerts-col-filter-popover__actions button:hover { background: #eff6ff; }
        .alerts-col-filter-popover__list { flex: 1 1 auto; overflow: auto; display: flex; flex-direction: column; gap: 0.2rem; min-height: 2rem; max-height: 11rem; }
        .alerts-col-filter-option { display: flex; align-items: flex-start; gap: 0.45rem; padding: 0.35rem 0.4rem; border-radius: 0.4rem; color: #334155; font-size: var(--sj-fs-md); font-weight: 500; cursor: pointer; user-select: none; }
        .alerts-col-filter-option:hover { background: #f8fafc; }
        .alerts-col-filter-option input { width: 0.95rem; height: 0.95rem; margin-top: 0.1rem; flex-shrink: 0; accent-color: #0b6fb6; cursor: pointer; }
        .alerts-col-filter-option span { line-height: 1.35; word-break: break-word; }
        .alerts-col-filter-popover__empty { margin: 0.35rem 0; color: #64748b; font-size: var(--sj-fs-sm); text-align: center; }
        .alerts-col-filter-popover__footer { margin-top: 0.55rem; padding-top: 0.55rem; border-top: 1px solid #e2e8f0; }
        .alerts-col-filter-popover__apply { width: 100%; padding: 0.45rem 0.75rem; border: none; border-radius: 0.45rem; background: #0b6fb6; color: #fff; font-size: var(--sj-fs-md); font-weight: 700; cursor: pointer; }
        .alerts-col-filter-popover__apply:hover { background: #085a93; }
        @media (max-width: 1180px) {
            .alerts-toolbar__top { grid-template-columns: 1fr; justify-items: center; row-gap: .9rem; }
            .alerts-toolbar__title, .alerts-toolbar__back { justify-self: center; }
            .alerts-overview { grid-template-columns: 1fr; }
        }
        @media (max-width: 768px) {
            .alerts-toolbar__filters, .alerts-toolbar__bottom-group { flex-direction: column; align-items: stretch; width: 100%; }
            .alerts-toolbar__center, .alerts-toolbar__search { width: 100%; }
            .alerts-toolbar__download, .alerts-period-picker, .alerts-period-picker__toggle, .alerts-toolbar__filters button, .alerts-toolbar__filters a, .alerts-toolbar__filters label, .alerts-period-picker__label { width: 100%; justify-content: center; }
            .alerts-period-picker { width: 100%; }
            .alerts-period-panel { position: fixed; left: 50%; right: auto; top: auto; bottom: 1rem; width: min(22rem, calc(100vw - 1.25rem)); transform: translateX(-50%); }
            .alerts-modal-wrap { padding-inline: .65rem; }
        }
    </style>
@endpush

@php
    $alertMonthShortNames = __('alerts.months_short');
@endphp

<x-app-layout>
    <x-slot name="header">
        <div id="alerts-toolbar-shell" class="alerts-toolbar-shell">
            <div class="alerts-toolbar">
                <div class="alerts-toolbar__top">
                    <h2 class="sj-section-header__title alerts-toolbar__title">{{ __('alerts.title') }}</h2>
                    <div class="alerts-toolbar__center">
                        <form id="alerts-filter-form" method="GET" action="{{ route('alerts.documents') }}" class="alerts-toolbar__filters">
                            <span class="alerts-period-picker__label">{{ __('alerts.months_label') }}</span>
                            <div class="alerts-period-picker">
                                <button
                                    type="button"
                                    id="alerts-period-toggle"
                                    class="alerts-period-picker__toggle @if (count($selectedMonths) > 0) has-selection @endif"
                                    aria-expanded="false"
                                    aria-controls="alerts-period-panel"
                                    aria-haspopup="dialog"
                                >
                                    <span id="alerts-period-summary" class="alerts-period-picker__summary">{{ __('alerts.select_months') }}</span>
                                    <svg class="alerts-period-picker__chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.94a.75.75 0 111.08 1.04l-4.24 4.5a.75.75 0 01-1.08 0l-4.24-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                                <div
                                    id="alerts-period-panel"
                                    class="alerts-period-panel hidden"
                                    role="dialog"
                                    aria-modal="true"
                                    aria-labelledby="alerts-period-year"
                                    hidden
                                >
                                    <div class="alerts-period-panel__header">
                                        <button type="button" class="alerts-period-panel__nav" data-period-year-step="-1" aria-label="{{ __('alerts.previous_year') }}">&#8249;</button>
                                        <span id="alerts-period-year" class="alerts-period-panel__year">{{ now()->year }}</span>
                                        <button type="button" class="alerts-period-panel__nav" data-period-year-step="1" aria-label="{{ __('alerts.next_year') }}">&#8250;</button>
                                    </div>
                                    <div id="alerts-period-month-grid" class="alerts-period-panel__grid"></div>
                                    <div class="alerts-period-panel__footer">
                                        <span id="alerts-period-hint" class="alerts-period-panel__hint">{{ __('alerts.period_hint_empty') }}</span>
                                        <button type="button" id="alerts-period-clear" class="alerts-period-panel__clear">{{ __('alerts.clear') }}</button>
                                    </div>
                                </div>
                            </div>
                            <div id="alerts-month-hidden-inputs" hidden>
                                @foreach ($selectedMonths as $monthValue)
                                    <input type="hidden" name="months[]" value="{{ $monthValue }}">
                                @endforeach
                            </div>
                            <button type="submit">{{ __('alerts.filter') }}</button>
                            @if ($hasMonthFilter)
                                <a href="{{ route('alerts.documents') }}">{{ __('alerts.all') }}</a>
                            @endif
                            <button
                                id="alerts-preview-button"
                                type="button"
                                class="alerts-toolbar__preview"
                                @disabled(!$previewAvailable)
                                title="{{ $previewAvailable ? __('alerts.view_relation') : __('alerts.pdf_preview_unavailable') }}"
                                aria-label="{{ __('alerts.view_relation') }}"
                            >
                                <img src="{{ asset('images/Ojo.webp') }}" alt="" aria-hidden="true">
                            </button>
                            <button id="alerts-download-button" type="submit" form="alerts-download-form" class="alerts-toolbar__download" disabled>{{ __('alerts.download_relation') }}</button>
                        </form>
                    </div>
                    <a href="{{ route('reports.index') }}" class="alerts-toolbar__back">{{ __('Volver') }}</a>
                </div>
                <div class="alerts-toolbar__bottom">
                    <div class="alerts-toolbar__bottom-group">
                        <div class="alerts-toolbar__search">
                            <input id="alerts-search" type="search" placeholder="{{ __('alerts.search_all_columns') }}">
                        </div>
                        <div id="alerts-selected-count" class="alerts-toolbar__count">0 {{ __('alerts.selected_count') }}</div>
                    </div>
                </div>
            </div>
        </div>
    </x-slot>

    <div class="py-8" data-alerts-page>
        <div class="sj-page-shell sj-page-shell--wide space-y-6">
            @include('company.partials.letter-readiness')
            <section class="sj-ui-kpi-grid mb-0" style="grid-template-columns: repeat(3, minmax(0, 1fr));">
                <button type="button" class="sj-ui-kpi sj-ui-kpi--red text-left" data-open-modal="expired">
                    <span class="sj-ui-kpi__label">{{ $monthLabel }}</span>
                    <div class="sj-ui-kpi__row">
                        <span class="sj-ui-kpi__value">{{ $summaryCards['expired']['count'] }}</span>
                    </div>
                    <span class="text-sm font-semibold text-slate-900">{{ $summaryCards['expired']['label'] }}</span>
                    <span class="text-xs leading-snug text-slate-500">{{ $summaryCards['expired']['subtitle'] }}</span>
                    <span class="text-xs font-bold text-[#0b6fb6]">{{ __('alerts.open_detail') }}</span>
                </button>
                <button type="button" class="sj-ui-kpi sj-ui-kpi--amber text-left" data-open-modal="expiring">
                    <span class="sj-ui-kpi__label">{{ $monthLabel }}</span>
                    <div class="sj-ui-kpi__row">
                        <span class="sj-ui-kpi__value">{{ $summaryCards['expiring']['count'] }}</span>
                    </div>
                    <span class="text-sm font-semibold text-slate-900">{{ $summaryCards['expiring']['label'] }}</span>
                    <span class="text-xs leading-snug text-slate-500">{{ $summaryCards['expiring']['subtitle'] }}</span>
                    <span class="text-xs font-bold text-[#0b6fb6]">{{ __('alerts.open_detail') }}</span>
                </button>
                <button type="button" class="sj-ui-kpi sj-ui-kpi--green text-left" data-open-modal="no_alerts">
                    <span class="sj-ui-kpi__label">{{ $monthLabel }}</span>
                    <div class="sj-ui-kpi__row">
                        <span class="sj-ui-kpi__value">{{ $summaryCards['no_alerts']['count'] }}</span>
                    </div>
                    <span class="text-sm font-semibold text-slate-900">{{ $summaryCards['no_alerts']['label'] }}</span>
                    <span class="text-xs leading-snug text-slate-500">{{ $summaryCards['no_alerts']['subtitle'] }}</span>
                    <span class="text-xs font-bold text-[#0b6fb6]">{{ __('alerts.open_detail') }}</span>
                </button>
            </section>

            <form id="alerts-download-form" method="POST" action="{{ route('alerts.documents.download') }}">
                @csrf
                <div id="alerts-download-month-inputs">
                    @foreach ($selectedMonths as $monthValue)
                        <input type="hidden" name="months[]" value="{{ $monthValue }}">
                    @endforeach
                </div>
                <div id="alerts-modal-layer" class="alerts-modal-layer hidden" aria-hidden="true">
                    <button type="button" class="alerts-modal-backdrop" data-close-modal aria-label="{{ __('alerts.close') }}"></button>
                    <div class="alerts-modal-wrap">
                        <section class="alerts-modal-panel hidden" data-alerts-modal="expired" role="dialog" aria-modal="true" aria-labelledby="alerts-modal-title-expired">
                            <div class="alerts-modal-panel__header">
                                <div>
                                    <h3 id="alerts-modal-title-expired" class="alerts-modal-panel__title">{{ $summaryCards['expired']['label'] }}</h3>
                                    <div class="alerts-modal-panel__subtitle">{{ $summaryCards['expired']['subtitle'] }}</div>
                                    <div class="alerts-modal-panel__toolbar">
                                        <span id="expired-visible-count" class="alerts-modal-panel__count" data-alerts-visible-count data-target-body="expired-alerts-body">0 {{ __('alerts.weapons_in_list') }}</span>
                                        <button type="button" class="alerts-modal-panel__clear-filters hidden" data-clear-column-filters="expired-alerts-body">{{ __('alerts.clear_column_filters') }}</button>
                                        <label class="alerts-modal-panel__toggle">
                                            <input type="checkbox" class="alerts-exclude-novedades" data-target-body="expired-alerts-body">
                                            <span>{{ __('alerts.exclude_non_revalidatable') }}</span>
                                        </label>
                                    </div>
                                </div>
                                <div class="alerts-modal-panel__header-actions">
                                    <label class="alerts-modal-panel__toggle">
                                        <input type="checkbox" class="alert-select-all-toggle" data-target-body="expired-alerts-body">
                                        <span>{{ __('alerts.select_all') }}</span>
                                    </label>
                                    <button type="button" class="alerts-modal-panel__close" data-close-modal>{{ __('alerts.close') }}</button>
                                </div>
                            </div>
                            <div class="alerts-modal-panel__body">
                                <div class="overflow-x-auto sj-table-wrap">
                                    <table class="sj-table sj-table--align-left min-w-full text-sm">
                                        @include('alerts.partials.modal-table-head', ['targetBody' => 'expired-alerts-body'])
                                        <tbody id="expired-alerts-body">
                                            @forelse ($expired as $doc)
                                                @php
                                                    $alert = \App\Support\WeaponDocumentAlert::forComplianceDocument($doc);
                                                    $excludedFromRevalidation = $doc->weapon?->isExcludedFromRevalidationDocuments() ?? false;
                                                    $colCliente = $doc->weapon?->activeClientAssignment?->client?->name ?? __('alerts.without_client');
                                                    $colTipo = $doc->weapon?->weapon_type ?? '-';
                                                    $colSerie = $doc->weapon?->serial_number ?? '-';
                                                    $colVence = $doc->valid_until?->format('Y-m-d') ?? '-';
                                                    $colEstado = $alert['state'] ?? '-';
                                                    $colObservacion = $alert['observation'] ?? '-';
                                                @endphp
                                                <tr class="alert-document-row {{ $alert['row_class'] }}" data-blocking-novedad="{{ $excludedFromRevalidation ? '1' : '0' }}" data-col-cliente="{{ $colCliente }}" data-col-tipo="{{ $colTipo }}" data-col-serie="{{ $colSerie }}" data-col-vence="{{ $colVence }}" data-col-estado="{{ $colEstado }}" data-col-observacion="{{ $colObservacion }}" data-alert-search="{{ strtolower(trim($colCliente . ' ' . $colTipo . ' ' . $colSerie . ' ' . $colVence . ' ' . $colEstado . ' ' . $colObservacion)) }}">
                                                    <td class="px-3 py-2">
                                                        <label class="inline-flex items-center gap-2">
                                                            <input type="checkbox" name="weapon_ids[]" value="{{ $doc->weapon_id }}" class="alert-weapon-checkbox rounded border-gray-300 text-indigo-600">
                                                            <span>{{ $doc->weapon?->activeClientAssignment?->client?->name ?? __('alerts.without_client') }}</span>
                                                        </label>
                                                    </td>
                                                    <td class="px-3 py-2">{{ $doc->weapon?->weapon_type ?? '-' }}</td>
                                                    <td class="px-3 py-2">{{ $doc->weapon?->serial_number ?? '-' }}</td>
                                                    <td class="px-3 py-2">{{ $doc->valid_until?->format('Y-m-d') }}</td>
                                                    <td class="px-3 py-2 {{ $alert['text_class'] }}">{{ $alert['state'] }}</td>
                                                    <td class="px-3 py-2 {{ $alert['text_class'] }}">{{ $alert['observation'] }}</td>
                                                </tr>
                                            @empty
                                                <tr class="alerts-empty-row"><td colspan="6" class="px-3 py-6 text-center text-gray-500">{{ $summaryCards['expired']['empty'] }}</td></tr>
                                            @endforelse
                                            <tr id="expired-alerts-no-results" class="hidden"><td colspan="6" class="px-3 py-6 text-center text-gray-500">{{ __('alerts.no_results') }}</td></tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </section>

                        <section class="alerts-modal-panel hidden" data-alerts-modal="expiring" role="dialog" aria-modal="true" aria-labelledby="alerts-modal-title-expiring">
                            <div class="alerts-modal-panel__header">
                                <div>
                                    <h3 id="alerts-modal-title-expiring" class="alerts-modal-panel__title">{{ $summaryCards['expiring']['label'] }}</h3>
                                    <div class="alerts-modal-panel__subtitle">{{ $summaryCards['expiring']['subtitle'] }}</div>
                                    <div class="alerts-modal-panel__toolbar">
                                        <span id="expiring-visible-count" class="alerts-modal-panel__count" data-alerts-visible-count data-target-body="expiring-alerts-body">0 {{ __('alerts.weapons_in_list') }}</span>
                                        <button type="button" class="alerts-modal-panel__clear-filters hidden" data-clear-column-filters="expiring-alerts-body">{{ __('alerts.clear_column_filters') }}</button>
                                        <label class="alerts-modal-panel__toggle">
                                            <input type="checkbox" class="alerts-exclude-novedades" data-target-body="expiring-alerts-body">
                                            <span>{{ __('alerts.exclude_non_revalidatable') }}</span>
                                        </label>
                                    </div>
                                </div>
                                <div class="alerts-modal-panel__header-actions">
                                    <label class="alerts-modal-panel__toggle">
                                        <input type="checkbox" class="alert-select-all-toggle" data-target-body="expiring-alerts-body">
                                        <span>{{ __('alerts.select_all') }}</span>
                                    </label>
                                    <button type="button" class="alerts-modal-panel__close" data-close-modal>{{ __('alerts.close') }}</button>
                                </div>
                            </div>
                            <div class="alerts-modal-panel__body">
                                <div class="overflow-x-auto sj-table-wrap">
                                    <table class="sj-table sj-table--align-left min-w-full text-sm">
                                        @include('alerts.partials.modal-table-head', ['targetBody' => 'expiring-alerts-body'])
                                        <tbody id="expiring-alerts-body">
                                            @forelse ($expiring as $doc)
                                                @php
                                                    $alert = \App\Support\WeaponDocumentAlert::forComplianceDocument($doc);
                                                    $excludedFromRevalidation = $doc->weapon?->isExcludedFromRevalidationDocuments() ?? false;
                                                    $colCliente = $doc->weapon?->activeClientAssignment?->client?->name ?? __('alerts.without_client');
                                                    $colTipo = $doc->weapon?->weapon_type ?? '-';
                                                    $colSerie = $doc->weapon?->serial_number ?? '-';
                                                    $colVence = $doc->valid_until?->format('Y-m-d') ?? '-';
                                                    $colEstado = $alert['state'] ?? '-';
                                                    $colObservacion = $alert['observation'] ?? '-';
                                                @endphp
                                                <tr class="alert-document-row {{ $alert['row_class'] }}" data-blocking-novedad="{{ $excludedFromRevalidation ? '1' : '0' }}" data-col-cliente="{{ $colCliente }}" data-col-tipo="{{ $colTipo }}" data-col-serie="{{ $colSerie }}" data-col-vence="{{ $colVence }}" data-col-estado="{{ $colEstado }}" data-col-observacion="{{ $colObservacion }}" data-alert-search="{{ strtolower(trim($colCliente . ' ' . $colTipo . ' ' . $colSerie . ' ' . $colVence . ' ' . $colEstado . ' ' . $colObservacion)) }}">
                                                    <td class="px-3 py-2">
                                                        <label class="inline-flex items-center gap-2">
                                                            <input type="checkbox" name="weapon_ids[]" value="{{ $doc->weapon_id }}" class="alert-weapon-checkbox rounded border-gray-300 text-indigo-600">
                                                            <span>{{ $doc->weapon?->activeClientAssignment?->client?->name ?? __('alerts.without_client') }}</span>
                                                        </label>
                                                    </td>
                                                    <td class="px-3 py-2">{{ $doc->weapon?->weapon_type ?? '-' }}</td>
                                                    <td class="px-3 py-2">{{ $doc->weapon?->serial_number ?? '-' }}</td>
                                                    <td class="px-3 py-2">{{ $doc->valid_until?->format('Y-m-d') }}</td>
                                                    <td class="px-3 py-2 {{ $alert['text_class'] }}">{{ $alert['state'] }}</td>
                                                    <td class="px-3 py-2 {{ $alert['text_class'] }}">{{ $alert['observation'] }}</td>
                                                </tr>
                                            @empty
                                                <tr class="alerts-empty-row"><td colspan="6" class="px-3 py-6 text-center text-gray-500">{{ $summaryCards['expiring']['empty'] }}</td></tr>
                                            @endforelse
                                            <tr id="expiring-alerts-no-results" class="hidden"><td colspan="6" class="px-3 py-6 text-center text-gray-500">{{ __('alerts.no_results') }}</td></tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </section>

                        <section class="alerts-modal-panel hidden" data-alerts-modal="no_alerts" role="dialog" aria-modal="true" aria-labelledby="alerts-modal-title-no-alerts">
                            <div class="alerts-modal-panel__header">
                                <div>
                                    <h3 id="alerts-modal-title-no-alerts" class="alerts-modal-panel__title">{{ $summaryCards['no_alerts']['label'] }}</h3>
                                    <div class="alerts-modal-panel__subtitle">{{ $summaryCards['no_alerts']['subtitle'] }}</div>
                                    <div class="alerts-modal-panel__toolbar">
                                        <span id="no-alerts-visible-count" class="alerts-modal-panel__count" data-alerts-visible-count data-target-body="no-alerts-body">0 {{ __('alerts.weapons_in_list') }}</span>
                                        <button type="button" class="alerts-modal-panel__clear-filters hidden" data-clear-column-filters="no-alerts-body">{{ __('alerts.clear_column_filters') }}</button>
                                        <label class="alerts-modal-panel__toggle">
                                            <input type="checkbox" class="alerts-exclude-novedades" data-target-body="no-alerts-body">
                                            <span>{{ __('alerts.exclude_non_revalidatable') }}</span>
                                        </label>
                                    </div>
                                </div>
                                <div class="alerts-modal-panel__header-actions">
                                    <label class="alerts-modal-panel__toggle">
                                        <input type="checkbox" class="alert-select-all-toggle" data-target-body="no-alerts-body">
                                        <span>{{ __('alerts.select_all') }}</span>
                                    </label>
                                    <button type="button" class="alerts-modal-panel__close" data-close-modal>{{ __('alerts.close') }}</button>
                                </div>
                            </div>
                            <div class="alerts-modal-panel__body">
                                <div class="overflow-x-auto sj-table-wrap">
                                    <table class="sj-table sj-table--align-left min-w-full text-sm">
                                        @include('alerts.partials.modal-table-head', ['targetBody' => 'no-alerts-body'])
                                        <tbody id="no-alerts-body">
                                            @forelse ($noAlerts as $doc)
                                                @php
                                                    $excludedFromRevalidation = $doc->weapon?->isExcludedFromRevalidationDocuments() ?? false;
                                                    $colCliente = $doc->weapon?->activeClientAssignment?->client?->name ?? __('alerts.without_client');
                                                    $colTipo = $doc->weapon?->weapon_type ?? '-';
                                                    $colSerie = $doc->weapon?->serial_number ?? '-';
                                                    $colVence = $doc->valid_until?->format('Y-m-d') ?? '-';
                                                    $colEstado = __('alerts.no_alert');
                                                    $colObservacion = __('alerts.outside_alert_window');
                                                    $searchText = strtolower(trim($colCliente . ' ' . $colTipo . ' ' . $colSerie . ' ' . $colVence . ' ' . $colEstado . ' ' . $colObservacion));
                                                @endphp
                                                <tr class="alert-document-row" data-blocking-novedad="{{ $excludedFromRevalidation ? '1' : '0' }}" data-col-cliente="{{ $colCliente }}" data-col-tipo="{{ $colTipo }}" data-col-serie="{{ $colSerie }}" data-col-vence="{{ $colVence }}" data-col-estado="{{ $colEstado }}" data-col-observacion="{{ $colObservacion }}" data-alert-search="{{ $searchText }}">
                                                    <td class="px-3 py-2">
                                                        <label class="inline-flex items-center gap-2">
                                                            <input type="checkbox" name="weapon_ids[]" value="{{ $doc->weapon_id }}" class="alert-weapon-checkbox rounded border-gray-300 text-indigo-600">
                                                            <span>{{ $doc->weapon?->activeClientAssignment?->client?->name ?? __('alerts.without_client') }}</span>
                                                        </label>
                                                    </td>
                                                    <td class="px-3 py-2">{{ $doc->weapon?->weapon_type ?? '-' }}</td>
                                                    <td class="px-3 py-2">{{ $doc->weapon?->serial_number ?? '-' }}</td>
                                                    <td class="px-3 py-2">{{ $doc->valid_until?->format('Y-m-d') }}</td>
                                                    <td class="px-3 py-2 text-green-700">{{ __('alerts.no_alert') }}</td>
                                                    <td class="px-3 py-2 text-gray-700">{{ __('alerts.outside_alert_window') }}</td>
                                                </tr>
                                            @empty
                                                <tr class="alerts-empty-row"><td colspan="6" class="px-3 py-6 text-center text-gray-500">{{ $summaryCards['no_alerts']['empty'] }}</td></tr>
                                            @endforelse
                                            <tr id="no-alerts-no-results" class="hidden"><td colspan="6" class="px-3 py-6 text-center text-gray-500">{{ __('alerts.no_results') }}</td></tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </section>
                    </div>
                </div>
                <div
                    id="alerts-column-filter-popover"
                    class="hidden"
                    role="dialog"
                    aria-modal="true"
                    hidden
                >
                    <input
                        type="search"
                        class="alerts-col-filter-popover__search"
                        data-col-filter-search
                        placeholder="{{ __('alerts.filter_search_placeholder') }}"
                        autocomplete="off"
                    >
                    <div class="alerts-col-filter-popover__actions">
                        <button type="button" data-col-filter-select-all>{{ __('alerts.select_all') }}</button>
                        <button type="button" data-col-filter-clear>{{ __('alerts.clear') }}</button>
                    </div>
                    <div class="alerts-col-filter-popover__list" data-col-filter-list></div>
                    <div class="alerts-col-filter-popover__footer">
                        <button type="button" class="alerts-col-filter-popover__apply" data-col-filter-apply>{{ __('alerts.apply') }}</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div id="alerts-preview-modal" class="alerts-preview-modal" hidden>
        <button type="button" class="alerts-preview-modal__backdrop" data-preview-close aria-label="{{ __('Cerrar') }}"></button>
        <div class="alerts-preview-modal__panel" role="dialog" aria-modal="true" aria-labelledby="alerts-preview-title">
            <div class="alerts-preview-modal__bar">
                <h2 id="alerts-preview-title" class="alerts-preview-modal__title">{{ __('alerts.view_relation') }}</h2>
                <button type="button" class="alerts-preview-modal__close" data-preview-close>{{ __('Cerrar') }}</button>
            </div>
            <p id="alerts-preview-status" class="alerts-preview-modal__status" hidden></p>
            <iframe id="alerts-preview-frame" class="alerts-preview-modal__frame" title="{{ __('alerts.view_relation') }}" hidden></iframe>
        </div>
    </div>

    <script type="application/json" id="alerts-page-config">
        {!! json_encode([
            'monthShortNames' => $alertMonthShortNames,
            'selectedMonths' => $selectedMonths,
            'previewAvailable' => $previewAvailable,
            'previewUrl' => route('alerts.documents.preview'),
            'locale' => str_replace('_', '-', app()->getLocale()),
            'labels' => [
                'selectMonths' => __('alerts.select_months'),
                'allMonths' => __('alerts.all_months'),
                'periodsSelected' => __('alerts.periods_selected'),
                'periodHintEmpty' => __('alerts.period_hint_empty'),
                'periodHintCount' => __('alerts.period_hint_count'),
                'armaEnLista' => __('alerts.weapon_in_list'),
                'armasEnLista' => __('alerts.weapons_in_list'),
                'descargarRelacion' => __('alerts.download_relation'),
                'seleccionadas' => __('alerts.selected_count'),
                'filterSearchPlaceholder' => __('alerts.filter_search_placeholder'),
                'filterSelectAll' => __('alerts.select_all'),
                'filterClear' => __('alerts.clear'),
                'filterApply' => __('alerts.apply'),
                'clearColumnFilters' => __('alerts.clear_column_filters'),
                'filterActive' => __('alerts.filter_active'),
                'noFilterValues' => __('alerts.no_filter_values'),
            ],
        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}
    </script>

</x-app-layout>
