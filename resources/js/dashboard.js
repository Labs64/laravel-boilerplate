// Dashboard charts: log activity over a date range and registration sources.
import * as echarts from 'echarts/core';
import { LineChart, PieChart } from 'echarts/charts';
import { GridComponent, LegendComponent, TooltipComponent } from 'echarts/components';
import { CanvasRenderer } from 'echarts/renderers';

echarts.use([LineChart, PieChart, GridComponent, LegendComponent, TooltipComponent, CanvasRenderer]);

const LEVEL_COLORS = {
    emergency: '#b71c1c',
    alert: '#d32f2f',
    critical: '#f44336',
    error: '#ff5722',
    warning: '#ff9100',
    notice: '#4caf50',
    info: '#1976d2',
    debug: '#90caf9',
};

const css = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim();

async function getJson(url) {
    const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });

    if (!response.ok) {
        throw new Error(`Request failed with status ${response.status}`);
    }

    return response.json();
}

// Charts redraw on resize and when the theme changes.
const redraws = [];

function createChart(element, option) {
    const chart = echarts.init(element);
    const draw = () => chart.setOption(option(), true);

    new ResizeObserver(() => chart.resize()).observe(element);
    redraws.push(draw);

    return draw;
}

new MutationObserver(() => redraws.forEach((draw) => draw())).observe(document.documentElement, {
    attributes: true,
    attributeFilter: ['data-theme'],
});

const baseOption = () => ({
    textStyle: { fontFamily: css('--font'), color: css('--text-secondary') },
    tooltip: {
        backgroundColor: css('--bg-surface'),
        borderColor: css('--border-color'),
        textStyle: { color: css('--text') },
        confine: true,
    },
});

function logActivity(card) {
    const from = card.querySelector('[data-range-from]');
    const to = card.querySelector('[data-range-to]');
    const error = card.querySelector('[data-error]');
    const names = JSON.parse(card.dataset.levels);
    let data = {};

    const draw = createChart(card.querySelector('[data-chart]'), () => {
        const dates = Object.keys(data.error ?? {});

        return {
            ...baseOption(),
            tooltip: { ...baseOption().tooltip, trigger: 'axis' },
            legend: { type: 'scroll', bottom: 0, textStyle: { color: css('--text-secondary') } },
            grid: { top: 16, right: 12, bottom: 40, left: 8, containLabel: true },
            xAxis: { type: 'category', boundaryGap: false, data: dates, axisLine: { lineStyle: { color: css('--border-color') } } },
            yAxis: { type: 'value', minInterval: 1, splitLine: { lineStyle: { color: css('--border-color-light') } } },
            series: Object.entries(LEVEL_COLORS).map(([level, color]) => ({
                name: names[level],
                type: 'line',
                smooth: true,
                smoothMonotone: 'x',
                showSymbol: dates.length < 2,
                color,
                areaStyle: { opacity: 0.12 },
                data: dates.map((date) => data[level]?.[date] ?? 0),
            })),
        };
    });

    const showLevels = () => {
        const totals = Object.fromEntries(
            Object.keys(LEVEL_COLORS).map((level) => [level, Object.values(data[level] ?? {}).reduce((a, b) => a + b, 0)]),
        );
        const all = Object.values(totals).reduce((a, b) => a + b, 0);

        for (const [level, total] of Object.entries(totals)) {
            const row = document.querySelector(`[data-level="${level}"]`);

            row.querySelector('[data-count]').textContent = total;
            row.querySelector('.bar').style.transform = `scaleX(${all ? total / all : 0})`;
        }
    };

    const load = async () => {
        if (!from.value || !to.value || from.value > to.value) {
            return;
        }

        const url = new URL(card.dataset.url, window.location.origin);
        url.search = new URLSearchParams({ start: from.value, end: to.value });

        try {
            data = await getJson(url);
            error.hidden = true;

            // An empty period gets a sentence instead of a flat line.
            const empty = Object.values(data).every((days) => Object.values(days ?? {}).every((count) => !count));
            card.querySelector('[data-note]').hidden = !empty;
            card.querySelector('[data-chart]').hidden = empty;

            if (!empty) {
                draw();
            }
            showLevels();
        } catch (exception) {
            console.error(exception);
            error.hidden = false;
        }
    };

    // Local calendar date as YYYY-MM-DD.
    const day = (date) =>
        [date.getFullYear(), String(date.getMonth() + 1).padStart(2, '0'), String(date.getDate()).padStart(2, '0')].join('-');

    const ranges = {
        week: (now) => [new Date(now.getFullYear(), now.getMonth(), now.getDate() - 6), now],
        month: (now) => [new Date(now.getFullYear(), now.getMonth(), now.getDate() - 29), now],
        'this-month': (now) => [new Date(now.getFullYear(), now.getMonth(), 1), now],
        'last-month': (now) => [new Date(now.getFullYear(), now.getMonth() - 1, 1), new Date(now.getFullYear(), now.getMonth(), 0)],
    };

    const preset = card.querySelector('[data-range-preset]');

    preset.addEventListener('change', () => {
        if (ranges[preset.value]) {
            [from.value, to.value] = ranges[preset.value](new Date()).map(day);
            load();
        }
    });

    for (const input of [from, to]) {
        input.addEventListener('change', () => {
            preset.value = 'custom';
            load();
        });
    }

    load();
}

async function registrationUsage(card) {
    const element = card.querySelector('[data-chart]');
    const rows = [...card.querySelectorAll('[data-source]')];

    try {
        const counts = await getJson(card.dataset.url);
        const total = Object.values(counts).reduce((a, b) => a + b, 0);

        for (const row of rows) {
            const count = counts[row.dataset.source] ?? 0;

            row.querySelector('[data-count]').textContent = count;
            row.querySelector('[data-share]').textContent = `${total ? Math.round((100 / total) * count) : 0}%`;
        }

        // One source holds every account: a full ring says nothing, the table says it all.
        if (Object.values(counts).filter((count) => count > 0).length < 2) {
            card.querySelector('[data-note]').hidden = false;
            element.hidden = true;

            return;
        }

        createChart(element, () => ({
            ...baseOption(),
            tooltip: { ...baseOption().tooltip, trigger: 'item' },
            series: [
                {
                    type: 'pie',
                    radius: ['58%', '85%'],
                    label: { show: false },
                    itemStyle: { borderColor: css('--bg-surface'), borderWidth: 2 },
                    data: rows.map((row) => ({
                        name: row.dataset.label,
                        value: counts[row.dataset.source] ?? 0,
                        itemStyle: { color: row.dataset.color },
                    })),
                },
            ],
        }))();
    } catch (exception) {
        console.error(exception);
        card.querySelector('[data-error]').hidden = false;
    }
}

const logCard = document.getElementById('log_activity');
const registrationCard = document.getElementById('registration_usage');

if (logCard) {
    logActivity(logCard);
}

if (registrationCard) {
    registrationUsage(registrationCard);
}
