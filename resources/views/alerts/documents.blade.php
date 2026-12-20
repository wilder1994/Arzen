@push('styles')
    <style>
        .alerts-page { padding-top: 0.5rem; padding-bottom: 0.75rem; }
        .alerts-page .sj-ui-alert { margin-bottom: 0.5rem; padding: 0.4rem 0.6rem; border-radius: 4px; font-size: 0.71875rem; }
        .alerts-toolbar { align-items: center; margin-bottom: 0.5rem; }
        .alerts-toolbar .pf-search,
        .alerts-period-picker__toggle,
        .alerts-toolbar .pf-btn,
        .alerts-toolbar .pf-link {
            height: var(--pf-ctl-h);
        }
        .sj-form-compact form.alerts-toolbar label.pf-search { background: var(--pf-surface); margin: 0 !important; }
        .alerts-toolbar .pf-search input { height: 100%; width: 15rem; }
        .alerts-toolbar .pf-link { align-items: center; display: inline-flex; }
        .alerts-period-picker { position: relative; z-index: 20; }
        .alerts-period-picker__toggle {
            align-items: center;
            background: var(--pf-surface);
            border: 1px solid var(--pf-line-strong);
            border-radius: 4px;
            color: var(--pf-text);
            cursor: pointer;
            display: inline-flex;
            gap: 0.4rem;
            height: var(--pf-ctl-h);
            justify-content: flex-start;
            min-width: 12.25rem;
            padding: 0 0.5rem;
            transition: border-color .16s ease, box-shadow .16s ease, background .16s ease;
        }
        .alerts-period-picker__toggle:hover,
        .alerts-period-picker__toggle[aria-expanded="true"],
        .alerts-period-picker__toggle.has-selection { border-color: var(--pf-accent); }
        .alerts-period-picker__toggle[aria-expanded="true"] { box-shadow: 0 0 0 2px color-mix(in srgb, var(--pf-accent) 18%, transparent); }
        .alerts-period-picker__icon { color: var(--pf-accent); flex-shrink: 0; height: 0.85rem; width: 0.85rem; }
        .alerts-period-picker__summary { flex: 1; font-size: 0.71875rem; overflow: hidden; text-align: left; text-overflow: ellipsis; white-space: nowrap; }
        .alerts-period-picker__chevron { color: var(--pf-text-3); flex-shrink: 0; height: 0.75rem; transition: transform .16s ease; width: 0.75rem; }
        .alerts-period-picker__toggle[aria-expanded="true"] .alerts-period-picker__chevron { transform: rotate(180deg); }
        .alerts-period-panel {
            background: var(--pf-surface);
            border: 1px solid var(--pf-line-strong);
            border-radius: 6px;
            box-shadow: 0 14px 32px rgba(15, 23, 42, 0.16);
            left: 0;
            opacity: 0;
            padding: 0.6rem;
            pointer-events: none;
            position: absolute;
            top: calc(100% + 0.3rem);
            transform: translateY(-6px);
            transition: opacity .18s ease, transform .18s ease;
            width: min(19.25rem, calc(100vw - 2rem));
            z-index: 30;
        }
        .alerts-period-panel.is-open { opacity: 1; pointer-events: auto; transform: none; }
        .alerts-period-panel.hidden { display: none; }
        .alerts-period-panel__modes { display: grid; gap: 0.2rem; grid-template-columns: 1fr 1fr; margin-bottom: 0.5rem; }
        .alerts-period-panel__mode {
            background: var(--pf-fill);
            border: 1px solid var(--pf-line);
            border-radius: 4px;
            color: var(--pf-text-2);
            cursor: pointer;
            font-size: 0.6875rem;
            height: 1.5rem;
        }
        .alerts-period-panel__mode.is-active { background: color-mix(in srgb, var(--pf-accent) 14%, transparent); border-color: var(--pf-accent); color: var(--pf-accent); font-weight: 600; }
        .alerts-period-panel__header { align-items: center; display: flex; gap: 0.35rem; justify-content: space-between; margin-bottom: 0.45rem; }
        .alerts-period-panel__year { color: var(--pf-text); flex: 1; font-size: 0.78rem; font-weight: 600; text-align: center; }
        .alerts-period-panel__nav {
            background: var(--pf-fill);
            border: 1px solid var(--pf-line-strong);
            border-radius: 4px;
            color: var(--pf-text-2);
            cursor: pointer;
            height: 1.45rem;
            transition: border-color .15s ease, color .15s ease;
            width: 1.45rem;
        }
        .alerts-period-panel__nav:hover { border-color: var(--pf-accent); color: var(--pf-accent); }
        .alerts-period-panel__grid { display: grid; gap: 0.28rem; grid-template-columns: repeat(4, minmax(0, 1fr)); }
        .alerts-period-month {
            background: var(--pf-fill);
            border: 1px solid var(--pf-line);
            border-radius: 4px;
            color: var(--pf-text-2);
            cursor: pointer;
            font-size: 0.6875rem;
            min-height: 1.7rem;
            padding: 0.28rem 0.2rem;
            transition: background .15s ease, border-color .15s ease, color .15s ease, transform .15s ease;
        }
        .alerts-period-month:hover { border-color: var(--pf-accent); color: var(--pf-text); }
        .alerts-period-month.is-checked,
        .alerts-period-month.is-in-range { background: color-mix(in srgb, var(--pf-accent) 16%, transparent); border-color: var(--pf-accent); color: var(--pf-accent); font-weight: 600; }
        .alerts-period-month.is-range-edge { background: var(--pf-accent); border-color: var(--pf-accent); color: #fff; }
        .alerts-period-range { display: none; gap: 0.4rem; }
        .alerts-period-panel.is-range .alerts-period-range { display: grid; }
        .alerts-period-panel.is-range .alerts-period-panel__months { display: none; }
        .alerts-period-range__bounds { display: grid; gap: 0.35rem; grid-template-columns: 1fr 1fr; }
        .alerts-period-range__bounds div {
            background: var(--pf-fill);
            border: 1px solid var(--pf-line);
            border-radius: 4px;
            display: grid;
            gap: 0.08rem;
            padding: 0.28rem 0.4rem;
        }
        .alerts-period-range__bounds span { color: var(--pf-text-3); font-size: 0.59375rem; letter-spacing: 0.04em; text-transform: uppercase; }
        .alerts-period-range__bounds strong { color: var(--pf-text); font-size: 0.6875rem; font-weight: 600; }
        .alerts-period-range__weekdays,
        .alerts-period-range__grid { display: grid; gap: 0.12rem; grid-template-columns: repeat(7, minmax(0, 1fr)); }
        .alerts-period-range__weekdays span {
            color: var(--pf-text-3);
            font-size: 0.59375rem;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-align: center;
            text-transform: uppercase;
        }
        .alerts-period-day {
            background: transparent;
            border: 1px solid transparent;
            border-radius: 4px;
            color: var(--pf-text);
            cursor: pointer;
            font-size: 0.65625rem;
            min-height: 1.35rem;
            padding: 0;
            transition: background .15s ease, border-color .15s ease, color .15s ease;
        }
        .alerts-period-day:hover { background: var(--pf-fill); border-color: var(--pf-line-strong); }
        .alerts-period-day.is-outside { color: var(--pf-text-3); opacity: 0.42; }
        .alerts-period-day.is-in-range { background: color-mix(in srgb, var(--pf-accent) 14%, transparent); color: var(--pf-accent); }
        .alerts-period-day.is-edge { background: var(--pf-accent); border-color: var(--pf-accent); color: #fff; font-weight: 600; opacity: 1; }
        .alerts-period-day.is-today { box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--pf-accent) 45%, transparent); }
        .alerts-period-panel__footer { align-items: center; border-top: 1px solid var(--pf-line); display: flex; gap: 0.5rem; justify-content: space-between; margin-top: 0.4rem; padding-top: 0.35rem; }
        .alerts-period-panel__hint { color: var(--pf-text-3); font-size: 0.65625rem; line-height: 1.25; min-width: 0; }
        .alerts-period-panel__clear { background: transparent; border: 0; color: var(--pf-accent); cursor: pointer; font-size: 0.6875rem; padding: 0; }
        .alerts-toolbar__preview.is-ready,
        .alerts-toolbar__download.is-ready { border-color: var(--pf-accent); }
        .alerts-toolbar__download.is-ready { background: var(--pf-accent); color: #fff; }
        .alerts-page .pf-btn:disabled { cursor: not-allowed; opacity: 0.45; }
        .alerts-overview { display: grid; gap: 0.45rem; grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .alerts-card {
            background: var(--pf-surface);
            border: 1px solid var(--pf-line);
            border-left-width: 3px;
            border-radius: 4px;
            color: inherit;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            gap: 0.12rem;
            padding: 0.5rem 0.65rem;
            text-align: left;
        }
        .alerts-card:hover { border-color: var(--pf-accent); }
        .alerts-card--expired { border-left-color: #dc2626; }
        .alerts-card--expiring { border-left-color: #d97706; }
        .alerts-card--safe { border-left-color: #15803d; }
        .alerts-card__eyebrow { color: var(--pf-text-3); font-size: 0.625rem; letter-spacing: 0.05em; text-transform: uppercase; }
        .alerts-card__count { color: var(--pf-text); font-size: 1.05rem; font-variant-numeric: tabular-nums; font-weight: 600; line-height: 1.1; }
        .alerts-card__title { color: var(--pf-text); font-size: 0.75rem; font-weight: 600; }
        .alerts-card__subtitle { color: var(--pf-text-3); font-size: 0.65625rem; line-height: 1.25; }
        .alerts-card__action { color: var(--pf-accent); font-size: 0.6875rem; font-weight: 500; }
        .alerts-modal-layer { inset: var(--alerts-modal-top, 8rem) 0 0; position: fixed; z-index: 1050; }
        .alerts-modal-layer.hidden, .alerts-modal-panel.hidden { display: none; }
        .alerts-modal-backdrop { background: rgba(15, 23, 42, 0.22); border: 0; inset: 0; position: absolute; width: 100%; }
        .alerts-modal-wrap { height: 100%; margin: 0 auto; max-width: 77rem; padding: 0.5rem 0.75rem 0.75rem; position: relative; }
        .alerts-modal-panel {
            background: var(--pf-surface);
            border: 1px solid var(--pf-line-strong);
            border-radius: 4px;
            display: flex;
            flex-direction: column;
            height: 100%;
            overflow: hidden;
        }
        .alerts-modal-panel__header { align-items: flex-start; border-bottom: 1px solid var(--pf-line); display: flex; gap: 0.75rem; justify-content: space-between; padding: 0.5rem 0.65rem; }
        .alerts-modal-panel__title { color: var(--pf-text); font-size: 0.8125rem; font-weight: 600; line-height: 1.15; margin: 0; }
        .alerts-modal-panel__subtitle { color: var(--pf-text-3); font-size: 0.65625rem; margin-top: 0.15rem; }
        .alerts-modal-panel__header-actions { align-items: center; display: flex; gap: 0.5rem; }
        .alerts-modal-panel__close { }
        .alerts-modal-panel__body { flex: 1 1 auto; overflow: auto; padding: 0.45rem 0.55rem 0.55rem; }
        .alerts-modal-panel__toggle { align-items: center; color: var(--pf-text-2); display: inline-flex; font-size: 0.6875rem; gap: 0.3rem; }
        .alerts-modal-panel__toggle input { accent-color: var(--pf-accent); height: 0.8rem; width: 0.8rem; }
        .alerts-modal-panel__toolbar { align-items: center; display: flex; flex-wrap: wrap; gap: 0.4rem 0.75rem; margin-top: 0.3rem; }
        .alerts-modal-panel__count { color: var(--pf-text-2); font-size: 0.6875rem; font-weight: 500; }
        .alerts-modal-panel__clear-filters.hidden { display: none; }
        .alerts-table-wrap { border: 1px solid var(--pf-line); border-radius: 4px; overflow: auto; }
        .alerts-table { border-collapse: separate; border-spacing: 0; min-width: 100%; width: 100%; }
        .alerts-table-head th {
            background: #1a6572;
            color: #f3faf9;
            font-size: 0.625rem;
            font-weight: 500;
            letter-spacing: 0.04em;
            padding: 0.28rem 0.45rem;
            position: sticky;
            text-align: left;
            text-transform: uppercase;
            top: 0;
            z-index: 15;
        }
        html[data-theme="dark"] .alerts-table-head th { background: #1a4d56; color: #e7f1ef; }
        .alerts-col-filter { align-items: center; display: flex; gap: 0.3rem; justify-content: space-between; min-width: 0; }
        .alerts-col-filter__label { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .alerts-col-filter__trigger {
            align-items: center;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.35);
            border-radius: 3px;
            color: rgba(255, 255, 255, 0.9);
            cursor: pointer;
            display: inline-flex;
            height: 1.15rem;
            justify-content: center;
            padding: 0;
            width: 1.15rem;
        }
        .alerts-col-filter__trigger.is-active,
        .alerts-col-filter__trigger[aria-expanded="true"] { background: #fff; border-color: #fff; color: #1a6572; }
        .alerts-col-filter__icon { height: 0.7rem; width: 0.7rem; }
        .alerts-table td {
            border-top: 1px solid var(--pf-line);
            color: var(--pf-text);
            font-size: 0.71875rem;
            font-weight: 400;
            padding: 0.22rem 0.45rem;
            vertical-align: middle;
        }
        .alerts-table .alert-weapon-checkbox { accent-color: var(--pf-accent); height: 0.8rem; width: 0.8rem; }
        .alerts-table label { align-items: center; display: inline-flex; gap: 0.35rem; }
        #alerts-column-filter-popover {
            background: var(--pf-surface);
            border: 1px solid var(--pf-line-strong);
            border-radius: 4px;
            box-shadow: 0 8px 18px rgba(15, 23, 42, 0.14);
            display: flex;
            flex-direction: column;
            max-height: min(22rem, calc(100vh - 8rem));
            padding: 0.45rem;
            position: fixed;
            z-index: 1200;
        }
        #alerts-column-filter-popover.hidden { display: none; }
        .alerts-col-filter-popover__search {
            border: 1px solid var(--pf-line-strong);
            border-radius: 4px;
            color: var(--pf-text);
            font-size: 0.71875rem;
            height: var(--pf-ctl-h);
            margin-bottom: 0.35rem;
            padding: 0 0.45rem;
            width: 100%;
        }
        .alerts-col-filter-popover__actions { align-items: center; border-bottom: 1px solid var(--pf-line); display: flex; justify-content: space-between; margin-bottom: 0.3rem; padding-bottom: 0.3rem; }
        .alerts-col-filter-popover__actions button { background: transparent; border: 0; color: var(--pf-accent); cursor: pointer; font-size: 0.6875rem; padding: 0; }
        .alerts-col-filter-popover__list { display: flex; flex-direction: column; flex: 1 1 auto; gap: 0.1rem; max-height: 11rem; min-height: 2rem; overflow: auto; }
        .alerts-col-filter-option { align-items: flex-start; color: var(--pf-text); cursor: pointer; display: flex; font-size: 0.71875rem; gap: 0.35rem; padding: 0.2rem 0.25rem; }
        .alerts-col-filter-option input { accent-color: var(--pf-accent); height: 0.75rem; margin-top: 0.1rem; width: 0.75rem; }
        .alerts-col-filter-popover__empty { color: var(--pf-text-3); font-size: 0.6875rem; margin: 0.3rem 0; text-align: center; }
        .alerts-col-filter-popover__footer { border-top: 1px solid var(--pf-line); margin-top: 0.35rem; padding-top: 0.35rem; }
        .alerts-col-filter-popover__apply { width: 100%; }
        .alerts-preview-modal[hidden] { display: none !important; }
        .alerts-preview-modal { align-items: center; display: flex; inset: 0; justify-content: center; padding: 1rem; position: fixed; z-index: 4000; }
        .alerts-preview-modal__backdrop { background: rgba(15, 23, 42, 0.55); border: 0; inset: 0; position: absolute; }
        .alerts-preview-modal__panel { background: var(--pf-surface); border: 1px solid var(--pf-line-strong); border-radius: 4px; display: flex; flex-direction: column; height: min(92vh, 1100px); overflow: hidden; position: relative; width: min(980px, 100%); }
        .alerts-preview-modal__bar { align-items: center; border-bottom: 1px solid var(--pf-line); display: flex; justify-content: space-between; padding: 0.45rem 0.6rem; }
        .alerts-preview-modal__title { color: var(--pf-text); font-size: 0.8125rem; font-weight: 600; margin: 0; }
        .alerts-preview-modal__close { background: transparent; border: 0; color: var(--pf-text-2); cursor: pointer; font-size: 0.71875rem; }
        .alerts-preview-modal__frame { background: #f8fafc; border: 0; flex: 1 1 auto; width: 100%; }
        .alerts-preview-modal__status { color: var(--pf-text-3); margin: 0; padding: 1.25rem; text-align: center; }
        .alerts-preview-modal.is-notice .alerts-preview-modal__panel { height: auto; max-width: 32rem; }
        .alerts-preview-modal__notice { padding: 0.75rem; }
        .alerts-preview-modal__notice[hidden] { display: none; }
        .alerts-preview-modal__notice .sj-ui-alert { font-size: 0.71875rem; }
        .alerts-preview-modal__notice p { margin: 0; }
        .alerts-preview-modal__notice p + p { margin-top: 0.3rem; }
        .alerts-preview-modal__notice a { display: inline-block; margin-top: 0.4rem; }
        @media (max-width: 900px) {
            .alerts-overview { grid-template-columns: 1fr; }
            .alerts-toolbar .pf-search input { width: 100%; }
        }
    </style>
@endpush

@php
    $alertMonthShortNames = __('alerts.months_short');
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <h2>{{ __('alerts.title') }}</h2>
                <span class="pf-head__sub">{{ __('Vencimientos, revalidación y relación documental.') }}</span>
            </div>
            <div class="pf-keystats">
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value">{{ $summaryCards['expired']['count'] }}</span>
                    <span class="pf-keystats__label">{{ __('vencidos') }}</span>
                </span>
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value">{{ $summaryCards['expiring']['count'] }}</span>
                    <span class="pf-keystats__label">{{ __('por vencer') }}</span>
                </span>
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value">{{ $summaryCards['no_alerts']['count'] }}</span>
                    <span class="pf-keystats__label">{{ __('sin alerta') }}</span>
                </span>
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value" id="alerts-selected-count">0 {{ __('alerts.selected_count') }}</span>
                </span>
            </div>
        </div>
    </x-slot>

    <div class="alerts-page" data-alerts-page>
        <div class="sj-page-shell sj-page-shell--wide">
            <section class="pf wd">
                @include('company.partials.letter-readiness')

                <form id="alerts-filter-form" method="GET" action="{{ route('alerts.documents') }}" class="pf-toolbar alerts-toolbar">
                    <label class="pf-search">
                        <svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="7" cy="7" r="4.5"/><path d="m10.5 10.5 3 3" stroke-linecap="round"/></svg>
                        <input id="alerts-search" type="search" placeholder="{{ __('alerts.search_all_columns') }}" aria-label="{{ __('alerts.search_all_columns') }}">
                    </label>
                    <div class="alerts-period-picker">
                        <button
                            type="button"
                            id="alerts-period-toggle"
                            class="alerts-period-picker__toggle @if (count($selectedMonths) > 0) has-selection @endif"
                            aria-expanded="false"
                            aria-controls="alerts-period-panel"
                            aria-haspopup="dialog"
                        >
                            <svg class="alerts-period-picker__icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                <rect x="3.2" y="4.4" width="13.6" height="12.2" rx="1.6"/>
                                <path d="M3.2 8.1h13.6M7 3.2v2.6M13 3.2v2.6" stroke-linecap="round"/>
                            </svg>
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
                            <div class="alerts-period-panel__modes" role="tablist">
                                <button type="button" class="alerts-period-panel__mode is-active" data-period-mode="months">{{ __('alerts.mode_months') }}</button>
                                <button type="button" class="alerts-period-panel__mode" data-period-mode="range">{{ __('alerts.mode_range') }}</button>
                            </div>
                            <div class="alerts-period-panel__months">
                                <div class="alerts-period-panel__header">
                                    <button type="button" class="alerts-period-panel__nav" data-period-year-step="-1" aria-label="{{ __('alerts.previous_year') }}">&#8249;</button>
                                    <span id="alerts-period-year" class="alerts-period-panel__year">{{ now()->year }}</span>
                                    <button type="button" class="alerts-period-panel__nav" data-period-year-step="1" aria-label="{{ __('alerts.next_year') }}">&#8250;</button>
                                </div>
                                <div id="alerts-period-month-grid" class="alerts-period-panel__grid"></div>
                            </div>
                            <div class="alerts-period-range">
                                <div class="alerts-period-range__bounds">
                                    <div>
                                        <span>{{ __('alerts.range_from') }}</span>
                                        <strong id="alerts-period-range-from-label">—</strong>
                                    </div>
                                    <div>
                                        <span>{{ __('alerts.range_to') }}</span>
                                        <strong id="alerts-period-range-to-label">—</strong>
                                    </div>
                                </div>
                                <div class="alerts-period-panel__header">
                                    <button type="button" class="alerts-period-panel__nav" data-period-month-step="-1" aria-label="{{ __('alerts.previous_month') }}">&#8249;</button>
                                    <span id="alerts-period-range-title" class="alerts-period-panel__year"></span>
                                    <button type="button" class="alerts-period-panel__nav" data-period-month-step="1" aria-label="{{ __('alerts.next_month') }}">&#8250;</button>
                                </div>
                                <div id="alerts-period-weekdays" class="alerts-period-range__weekdays" aria-hidden="true"></div>
                                <div id="alerts-period-day-grid" class="alerts-period-range__grid"></div>
                            </div>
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
                    <span class="pf-toolbar__spacer"></span>
                    <button
                        id="alerts-preview-button"
                        type="button"
                        class="pf-btn alerts-toolbar__preview"
                        @disabled(!$previewAvailable)
                        title="{{ $previewAvailable ? __('alerts.view_relation') : __('alerts.pdf_preview_unavailable') }}"
                    >{{ __('alerts.view_relation') }}</button>
                    <button id="alerts-download-button" type="submit" form="alerts-download-form" class="pf-btn alerts-toolbar__download" disabled>{{ __('alerts.download_relation') }}</button>
                    <a href="{{ route('reports.index') }}" class="pf-btn">{{ __('Volver') }}</a>
                </form>

                <div class="alerts-overview">
                    <button type="button" class="alerts-card alerts-card--expired" data-open-modal="expired">
                        <span class="alerts-card__eyebrow">{{ $monthLabel }}</span>
                        <span class="alerts-card__count">{{ $summaryCards['expired']['count'] }}</span>
                        <span class="alerts-card__title">{{ $summaryCards['expired']['label'] }}</span>
                        <span class="alerts-card__subtitle">{{ $summaryCards['expired']['subtitle'] }}</span>
                        <span class="alerts-card__action">{{ __('alerts.open_detail') }}</span>
                    </button>
                    <button type="button" class="alerts-card alerts-card--expiring" data-open-modal="expiring">
                        <span class="alerts-card__eyebrow">{{ $monthLabel }}</span>
                        <span class="alerts-card__count">{{ $summaryCards['expiring']['count'] }}</span>
                        <span class="alerts-card__title">{{ $summaryCards['expiring']['label'] }}</span>
                        <span class="alerts-card__subtitle">{{ $summaryCards['expiring']['subtitle'] }}</span>
                        <span class="alerts-card__action">{{ __('alerts.open_detail') }}</span>
                    </button>
                    <button type="button" class="alerts-card alerts-card--safe" data-open-modal="no_alerts">
                        <span class="alerts-card__eyebrow">{{ $monthLabel }}</span>
                        <span class="alerts-card__count">{{ $summaryCards['no_alerts']['count'] }}</span>
                        <span class="alerts-card__title">{{ $summaryCards['no_alerts']['label'] }}</span>
                        <span class="alerts-card__subtitle">{{ $summaryCards['no_alerts']['subtitle'] }}</span>
                        <span class="alerts-card__action">{{ __('alerts.open_detail') }}</span>
                    </button>
                </div>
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
                        <section class="pf alerts-modal-panel hidden" data-alerts-modal="expired" role="dialog" aria-modal="true" aria-labelledby="alerts-modal-title-expired">
                            <div class="alerts-modal-panel__header">
                                <div>
                                    <h3 id="alerts-modal-title-expired" class="alerts-modal-panel__title">{{ $summaryCards['expired']['label'] }}</h3>
                                    <div class="alerts-modal-panel__subtitle">{{ $summaryCards['expired']['subtitle'] }}</div>
                                    <div class="alerts-modal-panel__toolbar">
                                        <span id="expired-visible-count" class="alerts-modal-panel__count" data-alerts-visible-count data-target-body="expired-alerts-body">0 {{ __('alerts.weapons_in_list') }}</span>
                                        <button type="button" class="pf-btn pf-btn--sm alerts-modal-panel__clear-filters hidden" data-clear-column-filters="expired-alerts-body">{{ __('alerts.clear_column_filters') }}</button>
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
                                    <button type="button" class="pf-btn alerts-modal-panel__close" data-close-modal>{{ __('alerts.close') }}</button>
                                </div>
                            </div>
                            <div class="alerts-modal-panel__body">
                                <div class="alerts-table-wrap">
                                    <table class="alerts-table">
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
                                                    <td>
                                                        <label>
                                                            <input type="checkbox" name="weapon_ids[]" value="{{ $doc->weapon_id }}" class="alert-weapon-checkbox">
                                                            <span>{{ $doc->weapon?->activeClientAssignment?->client?->name ?? __('alerts.without_client') }}</span>
                                                        </label>
                                                    </td>
                                                    <td>{{ $doc->weapon?->weapon_type ?? '-' }}</td>
                                                    <td>{{ $doc->weapon?->serial_number ?? '-' }}</td>
                                                    <td>{{ $doc->valid_until?->format('Y-m-d') }}</td>
                                                    <td class="{{ $alert['text_class'] }}">{{ $alert['state'] }}</td>
                                                    <td class="{{ $alert['text_class'] }}">{{ $alert['observation'] }}</td>
                                                </tr>
                                            @empty
                                                <tr class="alerts-empty-row"><td colspan="6">{{ $summaryCards['expired']['empty'] }}</td></tr>
                                            @endforelse
                                            <tr id="expired-alerts-no-results" class="hidden"><td colspan="6">{{ __('alerts.no_results') }}</td></tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </section>

                        <section class="pf alerts-modal-panel hidden" data-alerts-modal="expiring" role="dialog" aria-modal="true" aria-labelledby="alerts-modal-title-expiring">
                            <div class="alerts-modal-panel__header">
                                <div>
                                    <h3 id="alerts-modal-title-expiring" class="alerts-modal-panel__title">{{ $summaryCards['expiring']['label'] }}</h3>
                                    <div class="alerts-modal-panel__subtitle">{{ $summaryCards['expiring']['subtitle'] }}</div>
                                    <div class="alerts-modal-panel__toolbar">
                                        <span id="expiring-visible-count" class="alerts-modal-panel__count" data-alerts-visible-count data-target-body="expiring-alerts-body">0 {{ __('alerts.weapons_in_list') }}</span>
                                        <button type="button" class="pf-btn pf-btn--sm alerts-modal-panel__clear-filters hidden" data-clear-column-filters="expiring-alerts-body">{{ __('alerts.clear_column_filters') }}</button>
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
                                    <button type="button" class="pf-btn alerts-modal-panel__close" data-close-modal>{{ __('alerts.close') }}</button>
                                </div>
                            </div>
                            <div class="alerts-modal-panel__body">
                                <div class="alerts-table-wrap">
                                    <table class="alerts-table">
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
                                                    <td>
                                                        <label>
                                                            <input type="checkbox" name="weapon_ids[]" value="{{ $doc->weapon_id }}" class="alert-weapon-checkbox">
                                                            <span>{{ $doc->weapon?->activeClientAssignment?->client?->name ?? __('alerts.without_client') }}</span>
                                                        </label>
                                                    </td>
                                                    <td>{{ $doc->weapon?->weapon_type ?? '-' }}</td>
                                                    <td>{{ $doc->weapon?->serial_number ?? '-' }}</td>
                                                    <td>{{ $doc->valid_until?->format('Y-m-d') }}</td>
                                                    <td class="{{ $alert['text_class'] }}">{{ $alert['state'] }}</td>
                                                    <td class="{{ $alert['text_class'] }}">{{ $alert['observation'] }}</td>
                                                </tr>
                                            @empty
                                                <tr class="alerts-empty-row"><td colspan="6">{{ $summaryCards['expiring']['empty'] }}</td></tr>
                                            @endforelse
                                            <tr id="expiring-alerts-no-results" class="hidden"><td colspan="6">{{ __('alerts.no_results') }}</td></tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </section>

                        <section class="pf alerts-modal-panel hidden" data-alerts-modal="no_alerts" role="dialog" aria-modal="true" aria-labelledby="alerts-modal-title-no-alerts">
                            <div class="alerts-modal-panel__header">
                                <div>
                                    <h3 id="alerts-modal-title-no-alerts" class="alerts-modal-panel__title">{{ $summaryCards['no_alerts']['label'] }}</h3>
                                    <div class="alerts-modal-panel__subtitle">{{ $summaryCards['no_alerts']['subtitle'] }}</div>
                                    <div class="alerts-modal-panel__toolbar">
                                        <span id="no-alerts-visible-count" class="alerts-modal-panel__count" data-alerts-visible-count data-target-body="no-alerts-body">0 {{ __('alerts.weapons_in_list') }}</span>
                                        <button type="button" class="pf-btn pf-btn--sm alerts-modal-panel__clear-filters hidden" data-clear-column-filters="no-alerts-body">{{ __('alerts.clear_column_filters') }}</button>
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
                                    <button type="button" class="pf-btn alerts-modal-panel__close" data-close-modal>{{ __('alerts.close') }}</button>
                                </div>
                            </div>
                            <div class="alerts-modal-panel__body">
                                <div class="alerts-table-wrap">
                                    <table class="alerts-table">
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
                                                    <td>
                                                        <label>
                                                            <input type="checkbox" name="weapon_ids[]" value="{{ $doc->weapon_id }}" class="alert-weapon-checkbox">
                                                            <span>{{ $doc->weapon?->activeClientAssignment?->client?->name ?? __('alerts.without_client') }}</span>
                                                        </label>
                                                    </td>
                                                    <td>{{ $doc->weapon?->weapon_type ?? '-' }}</td>
                                                    <td>{{ $doc->weapon?->serial_number ?? '-' }}</td>
                                                    <td>{{ $doc->valid_until?->format('Y-m-d') }}</td>
                                                    <td class="text-green-700">{{ __('alerts.no_alert') }}</td>
                                                    <td>{{ __('alerts.outside_alert_window') }}</td>
                                                </tr>
                                            @empty
                                                <tr class="alerts-empty-row"><td colspan="6">{{ $summaryCards['no_alerts']['empty'] }}</td></tr>
                                            @endforelse
                                            <tr id="no-alerts-no-results" class="hidden"><td colspan="6">{{ __('alerts.no_results') }}</td></tr>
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
                        <button type="button" class="pf-btn pf-btn--primary alerts-col-filter-popover__apply" data-col-filter-apply>{{ __('alerts.apply') }}</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div id="alerts-preview-modal" class="pf alerts-preview-modal" hidden>
        <button type="button" class="alerts-preview-modal__backdrop" data-preview-close aria-label="{{ __('Cerrar') }}"></button>
        <div class="alerts-preview-modal__panel" role="dialog" aria-modal="true" aria-labelledby="alerts-preview-title">
            <div class="alerts-preview-modal__bar">
                <h2 id="alerts-preview-title" class="alerts-preview-modal__title">{{ __('alerts.view_relation') }}</h2>
                <button type="button" class="alerts-preview-modal__close" data-preview-close>{{ __('Cerrar') }}</button>
            </div>
            <p id="alerts-preview-status" class="alerts-preview-modal__status" hidden></p>
            <div id="alerts-preview-notice" class="alerts-preview-modal__notice" hidden>
                <div class="sj-ui-alert sj-ui-alert--warning" role="alert">
                    <svg class="sj-ui-alert__icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495ZM10 5a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0v-3.5A.75.75 0 0 1 10 5Zm0 9a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
                    </svg>
                    <div>
                        <p id="alerts-preview-notice-text">{{ __('alerts.letter_incomplete') }}</p>
                        <p id="alerts-preview-notice-fields" @if ($missingLetterFields === []) hidden @endif>{{ __('alerts.letter_missing_fields', ['fields' => implode(', ', $missingLetterFields)]) }}</p>
                        <a id="alerts-preview-notice-link" href="{{ $companyUrl }}">{{ __('alerts.letter_complete_link') }}</a>
                    </div>
                </div>
            </div>
            <iframe id="alerts-preview-frame" class="alerts-preview-modal__frame" title="{{ __('alerts.view_relation') }}" hidden></iframe>
        </div>
    </div>

    <script type="application/json" id="alerts-page-config">
        {!! json_encode([
            'monthShortNames' => $alertMonthShortNames,
            'selectedMonths' => $selectedMonths,
            'previewAvailable' => $previewAvailable,
            'previewUrl' => route('alerts.documents.preview'),
            'letterReady' => $letterReady,
            'missingLetterFields' => $missingLetterFields,
            'companyUrl' => $companyUrl,
            'locale' => str_replace('_', '-', app()->getLocale()),
            'labels' => [
                'selectMonths' => __('alerts.select_months'),
                'allMonths' => __('alerts.all_months'),
                'periodsSelected' => __('alerts.periods_selected'),
                'periodHintEmpty' => __('alerts.period_hint_empty'),
                'periodHintCount' => __('alerts.period_hint_count'),
                'rangeHint' => __('alerts.range_hint'),
                'armaEnLista' => __('alerts.weapon_in_list'),
                'armasEnLista' => __('alerts.weapons_in_list'),
                'viewRelation' => __('alerts.view_relation'),
                'descargarRelacion' => __('alerts.download_relation'),
                'letterIncomplete' => __('alerts.letter_incomplete'),
                'letterMissingFields' => __('alerts.letter_missing_fields', ['fields' => ':fields']),
                'letterCompleteLink' => __('alerts.letter_complete_link'),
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

    @include('alerts.partials.help')
</x-app-layout>
