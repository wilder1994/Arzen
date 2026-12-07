import * as echarts from 'echarts/core';
import { BarChart, LineChart, PictorialBarChart } from 'echarts/charts';
import { GridComponent, LegendComponent, TooltipComponent } from 'echarts/components';
import { CanvasRenderer } from 'echarts/renderers';

echarts.use([BarChart, LineChart, PictorialBarChart, GridComponent, LegendComponent, TooltipComponent, CanvasRenderer]);

const readChartData = () => {
    const node = document.getElementById('incidents-charts-data');
    if (!node) {
        return null;
    }

    try {
        return JSON.parse(node.textContent || '{}');
    } catch (error) {
        console.warn('incidents-charts-data', error);
        return null;
    }
};

const cssVar = (name, fallback) => {
    const value = getComputedStyle(document.documentElement).getPropertyValue(name).trim();
    return value || fallback;
};

const chartOpts = () => ({
    renderer: 'canvas',
    devicePixelRatio: Math.max(window.devicePixelRatio || 1, 1),
});

const disposeHostCharts = (host) => {
    if (!host?.__niCharts) {
        return;
    }

    host.__niCharts.forEach((chart) => {
        try {
            chart.dispose();
        } catch (error) {
            // ignore dispose races on live refresh
        }
    });

    if (host.__niChartsRo) {
        host.__niChartsRo.disconnect();
        host.__niChartsRo = null;
    }

    if (host.__niChartsResize) {
        window.removeEventListener('resize', host.__niChartsResize);
        host.__niChartsResize = null;
    }

    host.__niCharts = [];
};

const standingCylinders = (values, colors) => {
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

const baseAxis = (muted) => ({
    axisLine: { show: false },
    axisTick: { show: false },
    axisLabel: { color: muted, fontSize: 11 },
    splitLine: { lineStyle: { color: 'rgba(127,127,127,0.14)' } },
});

const renderTypes = (el, items, muted) => {
    const labels = items.map((item) => item.label);
    const values = items.map((item) => Number(item.value || 0));
    const colors = items.map((item) => item.color || cssVar('--pf-accent', '#1a6572'));
    const chart = echarts.init(el, null, chartOpts());

    chart.setOption({
        tooltip: { trigger: 'axis' },
        grid: { left: 8, right: 10, top: 28, bottom: 8, containLabel: true },
        xAxis: { type: 'category', data: labels, ...baseAxis(muted), splitLine: { show: false } },
        yAxis: { type: 'value', name: 'Casos', nameGap: 8, nameTextStyle: { color: muted, fontSize: 10 }, ...baseAxis(muted) },
        series: standingCylinders(values, colors),
    });

    return chart;
};

const renderTimeline = (el, timeline, i18n, muted, accent, secondary) => {
    const chart = echarts.init(el, null, chartOpts());
    chart.setOption({
        tooltip: { trigger: 'axis' },
        legend: {
            top: 0,
            itemWidth: 10,
            itemHeight: 8,
            textStyle: { color: muted, fontSize: 11 },
            data: [i18n.reported || 'Reportadas', i18n.closed || 'Cerradas'],
        },
        grid: { left: 8, right: 10, top: 36, bottom: 8, containLabel: true },
        xAxis: {
            type: 'category',
            data: timeline.labels || [],
            ...baseAxis(muted),
            splitLine: { show: false },
        },
        yAxis: { type: 'value', name: 'Casos', nameGap: 8, nameTextStyle: { color: muted, fontSize: 10 }, ...baseAxis(muted) },
        series: [
            {
                name: i18n.reported || 'Reportadas',
                type: 'line',
                smooth: true,
                showSymbol: true,
                symbolSize: 6,
                data: timeline.reported || [],
                itemStyle: { color: accent },
                lineStyle: { width: 2, color: accent },
            },
            {
                name: i18n.closed || 'Cerradas',
                type: 'line',
                smooth: true,
                showSymbol: true,
                symbolSize: 6,
                data: timeline.closed || [],
                itemStyle: { color: secondary },
                lineStyle: { width: 2, color: secondary },
            },
        ],
    });

    return chart;
};

const renderAging = (el, items, muted, accent, danger) => {
    const labels = items.map((item) => item.label);
    const values = items.map((item) => Number(item.value || 0));
    const colors = values.map((_, index) => (index === values.length - 1 ? danger : accent));
    const chart = echarts.init(el, null, chartOpts());

    chart.setOption({
        tooltip: { trigger: 'axis' },
        grid: { left: 8, right: 10, top: 28, bottom: 8, containLabel: true },
        xAxis: { type: 'category', data: labels, ...baseAxis(muted), splitLine: { show: false } },
        yAxis: { type: 'value', name: 'Casos', nameGap: 8, nameTextStyle: { color: muted, fontSize: 10 }, ...baseAxis(muted) },
        series: standingCylinders(values, colors),
    });

    return chart;
};

export function initIncidentCharts(config = {}) {
    const data = readChartData();
    const host = document.getElementById('incidents-charts');
    if (!data || !host) {
        return;
    }

    disposeHostCharts(host);

    const muted = cssVar('--pf-muted', '#6b7280');
    const accent = cssVar('--pf-accent', '#1a6572');
    const secondary = cssVar('--pf-text', '#334155');
    const danger = cssVar('--wd-danger', '#b42318');
    const i18n = config.i18n || {};
    const charts = [];

    const typesEl = document.getElementById('ni-chart-types');
    const timelineEl = document.getElementById('ni-chart-timeline');
    const agingEl = document.getElementById('ni-chart-aging');

    if (typesEl) {
        const items = Array.isArray(data.byType) ? data.byType : [];
        if (items.length) {
            charts.push(renderTypes(typesEl, items, muted));
        } else {
            typesEl.replaceChildren();
            typesEl.textContent = i18n.noData || 'Sin datos para el filtro actual.';
        }
    }

    if (timelineEl && data.timeline) {
        charts.push(renderTimeline(timelineEl, data.timeline, i18n, muted, accent, secondary));
    }

    if (agingEl) {
        const items = Array.isArray(data.aging) ? data.aging : [];
        if (items.length) {
            charts.push(renderAging(agingEl, items, muted, accent, danger));
        }
    }

    const resize = () => charts.forEach((chart) => chart.resize());
    host.__niChartsResize = resize;
    window.addEventListener('resize', resize);

    if (typeof ResizeObserver !== 'undefined') {
        const observer = new ResizeObserver(() => resize());
        observer.observe(host);
        host.__niChartsRo = observer;
    }

    requestAnimationFrame(() => {
        resize();
        requestAnimationFrame(resize);
    });
    host.__niCharts = charts;
}
