import * as echarts from 'echarts/core';
import { BarChart, LineChart, PictorialBarChart, PieChart } from 'echarts/charts';
import { GridComponent, LegendComponent, TooltipComponent } from 'echarts/components';
import { CanvasRenderer } from 'echarts/renderers';

echarts.use([BarChart, LineChart, PictorialBarChart, PieChart, GridComponent, LegendComponent, TooltipComponent, CanvasRenderer]);

const cssVar = (name, fallback) => {
    const value = getComputedStyle(document.documentElement).getPropertyValue(name).trim();
    return value || fallback;
};

const chartOpts = () => ({
    renderer: 'canvas',
    devicePixelRatio: Math.max(window.devicePixelRatio || 1, 1),
});

const baseAxis = (muted) => ({
    axisLine: { show: false },
    axisTick: { show: false },
    axisLabel: { color: muted, fontSize: 11 },
    splitLine: { lineStyle: { color: 'rgba(127,127,127,0.14)' } },
});

const quantityLabel = (muted) => ({
    show: true,
    position: 'top',
    distance: 12,
    color: muted,
    fontSize: 11,
    fontWeight: 700,
    formatter: (params) => String(Number(params.value ?? 0)),
});

const wrapCategoryLabel = (value) => {
    const text = String(value ?? '');
    if (text === 'Dar de Baja') {
        return 'Dadas\nde baja';
    }
    if (text === 'Para mantenimiento') {
        return 'Para\nmantenimiento';
    }
    return text;
};

const standingCylinders = (values, colors, muted) => {
    const width = 22;
    const cap = 9;
    const tone = (value, index, alpha) => ({
        value: value > 0 ? value : null,
        itemStyle: { color: colors[index % colors.length], opacity: alpha },
    });

    return [
        {
            type: 'pictorialBar',
            symbol: 'circle',
            symbolSize: [width, cap],
            symbolPosition: 'start',
            symbolOffset: [0, cap / 2],
            z: 1,
            silent: true,
            data: values.map((value, index) => tone(value, index, 0.7)),
        },
        {
            type: 'bar',
            barWidth: width,
            barGap: '-100%',
            z: 2,
            label: quantityLabel(muted),
            data: values.map((value, index) => ({
                value,
                itemStyle: { color: colors[index % colors.length], borderRadius: 0 },
            })),
        },
        {
            type: 'pictorialBar',
            symbol: 'circle',
            symbolSize: [width, cap],
            symbolPosition: 'end',
            symbolOffset: [0, -cap / 2],
            z: 3,
            silent: true,
            data: values.map((value, index) => tone(value, index, 1)),
        },
    ];
};

const disposeHostCharts = (host) => {
    if (!host?.__dbCharts) {
        return;
    }

    host.__dbCharts.forEach((chart) => {
        try {
            chart.dispose();
        } catch (error) {
            // ignore
        }
    });

    if (host.__dbChartsRo) {
        host.__dbChartsRo.disconnect();
        host.__dbChartsRo = null;
    }

    if (host.__dbChartsResize) {
        window.removeEventListener('resize', host.__dbChartsResize);
        host.__dbChartsResize = null;
    }

    host.__dbCharts = [];
};

const emptyMessage = (el, text) => {
    el.replaceChildren();
    el.textContent = text || 'Sin datos';
};

const renderCylinders = (el, items, muted, yName = 'Casos') => {
    const labels = items.map((item) => item.label);
    const values = items.map((item) => Number(item.value || 0));
    const colors = items.map((item) => item.color || cssVar('--pf-accent', '#1a6572'));
    const chart = echarts.init(el, null, chartOpts());
    chart.setOption({
        tooltip: { trigger: 'axis' },
        grid: { left: 8, right: 10, top: 40, bottom: 8, containLabel: true },
        xAxis: {
            type: 'category',
            data: labels,
            ...baseAxis(muted),
            splitLine: { show: false },
            axisLabel: {
                color: muted,
                fontSize: 11,
                interval: 0,
                hideOverlap: false,
                lineHeight: 14,
                formatter: wrapCategoryLabel,
            },
        },
        yAxis: {
            type: 'value',
            name: yName,
            nameGap: 8,
            nameTextStyle: { color: muted, fontSize: 10 },
            boundaryGap: [0, '18%'],
            ...baseAxis(muted),
        },
        series: standingCylinders(values, colors, muted),
    });
    return chart;
};

const renderDualLine = (el, labels, seriesA, seriesB, muted, colorA, colorB, nameA, nameB, yName) => {
    const chart = echarts.init(el, null, chartOpts());
    chart.setOption({
        tooltip: { trigger: 'axis' },
        legend: {
            top: 0,
            itemWidth: 10,
            itemHeight: 8,
            textStyle: { color: muted, fontSize: 11 },
            data: [nameA, nameB],
        },
        grid: { left: 8, right: 10, top: 36, bottom: 8, containLabel: true },
        xAxis: { type: 'category', data: labels, ...baseAxis(muted), splitLine: { show: false } },
        yAxis: { type: 'value', name: yName, nameGap: 8, nameTextStyle: { color: muted, fontSize: 10 }, ...baseAxis(muted) },
        series: [
            {
                name: nameA,
                type: 'line',
                smooth: true,
                showSymbol: true,
                symbolSize: 6,
                data: seriesA,
                itemStyle: { color: colorA },
                lineStyle: { width: 2, color: colorA },
            },
            {
                name: nameB,
                type: 'line',
                smooth: true,
                showSymbol: true,
                symbolSize: 6,
                data: seriesB,
                itemStyle: { color: colorB },
                lineStyle: { width: 2, color: colorB },
            },
        ],
    });
    return chart;
};

const renderSingleLine = (el, labels, values, muted, color, name, yName) => {
    const chart = echarts.init(el, null, chartOpts());
    chart.setOption({
        tooltip: { trigger: 'axis', valueFormatter: (value) => `${value}%` },
        legend: {
            top: 0,
            itemWidth: 10,
            itemHeight: 8,
            textStyle: { color: muted, fontSize: 11 },
            data: [name],
        },
        grid: { left: 8, right: 10, top: 36, bottom: 8, containLabel: true },
        xAxis: { type: 'category', data: labels, ...baseAxis(muted), splitLine: { show: false } },
        yAxis: {
            type: 'value',
            min: 0,
            max: 100,
            name: yName,
            nameGap: 8,
            nameTextStyle: { color: muted, fontSize: 10 },
            ...baseAxis(muted),
        },
        series: [
            {
                name,
                type: 'line',
                smooth: true,
                showSymbol: true,
                symbolSize: 6,
                data: values,
                itemStyle: { color },
                lineStyle: { width: 2, color },
                areaStyle: { color, opacity: 0.08 },
            },
        ],
    });
    return chart;
};

const renderStackedRenewal = (el, renewal, muted, i18n) => {
    const labels = renewal.labels || [];
    const chart = echarts.init(el, null, chartOpts());
    const seriesDefs = [
        { key: 'vigente', name: i18n.vigente || 'Vigente', color: '#15803d' },
        { key: 'preventiva', name: i18n.preventiva || 'Preventiva', color: '#d97706' },
        { key: 'por_vencer', name: i18n.porVencer || 'Por vencer', color: '#ea580c' },
        { key: 'vencido', name: i18n.vencido || 'Vencido', color: '#dc2626' },
        { key: 'incautada', name: i18n.incautada || 'Incautación en trámite', color: '#9f1239' },
    ];

    chart.setOption({
        tooltip: { trigger: 'axis' },
        legend: {
            top: 0,
            type: 'scroll',
            itemWidth: 10,
            itemHeight: 8,
            textStyle: { color: muted, fontSize: 10 },
            data: seriesDefs.map((def) => def.name),
        },
        grid: { left: 8, right: 10, top: 48, bottom: 8, containLabel: true },
        xAxis: { type: 'category', data: labels, ...baseAxis(muted), splitLine: { show: false } },
        yAxis: {
            type: 'value',
            name: 'Docs',
            nameGap: 8,
            nameTextStyle: { color: muted, fontSize: 10 },
            boundaryGap: [0, '18%'],
            ...baseAxis(muted),
        },
        series: seriesDefs.map((def, seriesIndex) => ({
            name: def.name,
            type: 'bar',
            stack: 'renewal',
            barWidth: 16,
            data: renewal[def.key] || [],
            itemStyle: { color: def.color },
            label: {
                ...quantityLabel(muted),
                formatter: (params) => {
                    const index = params.dataIndex;
                    const total = seriesDefs.reduce(
                        (sum, item) => sum + Number((renewal[item.key] || [])[index] || 0),
                        0
                    );
                    const topIndex = seriesDefs.reduce((found, item, itemIndex) => (
                        Number((renewal[item.key] || [])[index] || 0) > 0 ? itemIndex : found
                    ), 0);

                    return seriesIndex === topIndex ? String(total) : '';
                },
            },
        })),
    });

    return chart;
};

export function initDashboardCharts(payload = {}, i18n = {}) {
    const host = document.getElementById('dashboard-charts');
    if (!host) {
        return;
    }

    disposeHostCharts(host);

    const data = payload?.chart_config || payload?.charts || payload || {};
    const muted = cssVar('--sj-muted', cssVar('--pf-text-3', '#5a6f68'));
    const accent = cssVar('--sj-accent', cssVar('--pf-accent', '#1a6572'));
    const ok = cssVar('--sj-success', cssVar('--wd-ok', '#157a3a'));
    const danger = cssVar('--sj-danger', cssVar('--wd-danger', '#b42318'));
    const charts = [];
    const noData = i18n.noData || 'Sin datos para el filtro actual.';

    const map = [
        {
            id: 'db-chart-incidents-type',
            run: (el) => {
                const items = Array.isArray(data.incidentsByType) ? data.incidentsByType : [];
                if (!items.length) {
                    emptyMessage(el, noData);
                    return null;
                }
                return renderCylinders(el, items, muted, 'Casos');
            },
        },
        {
            id: 'db-chart-aging',
            run: (el) => {
                const items = Array.isArray(data.aging) ? data.aging : [];
                if (!items.length) {
                    emptyMessage(el, noData);
                    return null;
                }
                const colored = items.map((item, index) => ({
                    ...item,
                    color: index === items.length - 1 ? danger : accent,
                }));
                return renderCylinders(el, colored, muted, 'Casos');
            },
        },
        {
            id: 'db-chart-custody',
            run: (el) => {
                const items = Array.isArray(data.custody) ? data.custody : [];
                if (!items.length) {
                    emptyMessage(el, noData);
                    return null;
                }
                return renderCylinders(el, items, muted, 'Armas');
            },
        },
        {
            id: 'db-chart-incident-timeline',
            run: (el) => {
                const timeline = data.incidentTimeline || {};
                return renderDualLine(
                    el,
                    timeline.labels || [],
                    timeline.reported || [],
                    timeline.closed || [],
                    muted,
                    '#1d4ed8',
                    '#c2410c',
                    i18n.reported || 'Reportadas',
                    i18n.closed || 'Cerradas',
                    'Casos'
                );
            },
        },
        {
            id: 'db-chart-compliance',
            run: (el) => {
                const trend = data.complianceTrend || {};
                return renderSingleLine(
                    el,
                    trend.labels || [],
                    trend.values || [],
                    muted,
                    accent,
                    i18n.compliance || '% vigentes',
                    '%'
                );
            },
        },
        {
            id: 'db-chart-transfer-timeline',
            run: (el) => {
                const timeline = data.transferTimeline || {};
                return renderDualLine(
                    el,
                    timeline.labels || [],
                    timeline.pending || [],
                    timeline.accepted || [],
                    muted,
                    danger,
                    ok,
                    i18n.pending || 'Pendientes',
                    i18n.accepted || 'Aceptadas',
                    'Transferencias'
                );
            },
        },
        {
            id: 'db-chart-renewal',
            run: (el) => {
                const renewal = data.renewal || {};
                if (!Array.isArray(renewal.labels) || renewal.labels.length === 0) {
                    emptyMessage(el, noData);
                    return null;
                }
                return renderStackedRenewal(el, renewal, muted, i18n);
            },
        },
    ];

    map.forEach(({ id, run }) => {
        const el = document.getElementById(id);
        if (!el) {
            return;
        }
        el.replaceChildren();
        const chart = run(el);
        if (chart) {
            charts.push(chart);
        }
    });

    const resize = () => charts.forEach((chart) => chart.resize());
    host.__dbChartsResize = resize;
    window.addEventListener('resize', resize);

    if (typeof ResizeObserver !== 'undefined') {
        const observer = new ResizeObserver(() => resize());
        observer.observe(host);
        host.__dbChartsRo = observer;
    }

    requestAnimationFrame(() => {
        resize();
        requestAnimationFrame(resize);
    });

    host.__dbCharts = charts;
}
