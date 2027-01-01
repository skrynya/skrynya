import { describe, expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import { customRangeDays } from '@/components/dashboard/dashboardPeriodControl';
import DashboardKpiCard from '@/components/dashboard/DashboardKpiCard.vue';
import DashboardRingChart from '@/components/dashboard/DashboardRingChart.vue';
import DashboardPeriodChart from '@/components/dashboard/DashboardPeriodChart.vue';
import {
    comparisonBuckets,
    comparisonScale,
    donutSegments,
    stateCharts,
} from '@/components/dashboard/dashboardCharts';
import type {
    DashboardCount,
    DashboardKpi,
    DashboardReport,
} from '@/types/dashboard';
import {
    dailyBars,
    alertHref,
    eventHref,
} from '@/components/dashboard/dashboardPresentation';

vi.mock('@/composables/useTranslation', () => ({ __: (key: string) => key }));
vi.mock('@inertiajs/vue3', () => ({
    Link: {
        props: ['href'],
        setup:
            (props: { href: string }, { slots }: any) =>
            () =>
                h('a', { href: props.href }, slots.default?.()),
    },
}));

describe('dashboard presentation', () => {
    it('preserves real zero counts and scales the daily graph to its maximum', () => {
        const bars = dailyBars([
            { date: '2026-12-31', count: 0 },
            { date: '2027-01-01', count: 4 },
        ]);
        expect(bars[0]?.height).toBe(0);
        expect(bars[1]?.height).toBe(55);
        expect(bars[0]?.y).toBe(58);
        expect(dailyBars([])).toEqual([]);
    });

    it('links only to actual organization-specific routes and valid filters', () => {
        expect(eventHref('items', 20, 40)).toBe('/items/20/40');
        expect(eventHref('containers', 20, 40)).toBe('/containers/20/40');
        expect(eventHref('unknown', 20, 40)).toBeNull();
        expect(alertHref('missing_barcode', 'items', 20)).toBe(
            '/items/20?barcode=no',
        );
    });

    it('renders the current count and labels the chart as new records, not historical stock', async () => {
        const html = await renderToString(
            createSSRApp({
                render: () =>
                    h(DashboardKpiCard, {
                        organizationId: 20,
                        metric: {
                            key: 'items',
                            count: 12,
                            created: 0,
                            previous_created: 2,
                            series: [{ date: '2027-01-01', count: 0 }],
                            previous_series: [{ date: '2026-12-31', count: 2 }],
                            details: [],
                        },
                    }),
            }),
        );
        expect(html).toContain('dashboard.entity.items');
        expect(html).toContain('dashboard.daily_created');
        expect(html).toContain('href="/items/20"');
        expect(html).toContain('2027-01-01: 0');
        expect(html).toMatch(/>\s*-2<\/span>/);
    });
});

describe('dashboard charts', () => {
    const baseReport: DashboardReport = {
        days: 7,
        custom_period: false,
        location_id: null,
        start_date: '2027-01-01',
        end_date: '2027-01-07',
        counts: [],
        kpis: [],
        stock: [],
        distributions: [],
        locations: [],
        recent_activity: [],
        alerts: [],
    };
    const kpi = (
        key: string,
        count: number,
        details: DashboardCount[],
    ): DashboardKpi => ({
        key,
        count,
        details,
        created: 0,
        previous_created: 0,
        series: [],
        previous_series: [],
    });
    it('partitions stock and container counts without confusing virtual bundles or hidden contents', () => {
        const report = {
            ...baseReport,
            kpis: [
                kpi('items', 10, [
                    { key: 'in_stock', count: 7 },
                    { key: 'out_of_stock', count: 2 },
                    { key: 'virtual_bundles', count: 1 },
                ]),
                kpi('containers', 5, [
                    { key: 'active', count: 4 },
                    { key: 'occupied', count: 2 },
                ]),
            ],
            alerts: [
                {
                    key: 'missing_barcode',
                    entity: 'items',
                    severity: 'info' as const,
                    count: 3,
                },
            ],
        };
        const charts = stateCharts(report);
        expect(
            charts.map((chart) => [
                chart.key,
                chart.slices.map((row) => row.count),
            ]),
        ).toEqual([
            ['stock_status', [7, 2, 1]],
            ['barcode_coverage', [7, 3]],
            ['container_status', [2, 2, 1]],
        ]);
        const restricted = stateCharts({
            ...baseReport,
            kpis: [kpi('containers', 5, [{ key: 'active', count: 4 }])],
        });
        expect(restricted[0]?.slices.map((row) => row.key)).toEqual([
            'active',
            'inactive',
        ]);
        const selected = stateCharts({
            ...baseReport,
            location_id: 4,
            kpis: [kpi('items', 2, [])],
        });
        expect(selected.map((chart) => chart.key)).toEqual([
            'barcode_coverage',
        ]);
    });

    it('handles real zero counts, scales slices and preserves the two date ranges', () => {
        expect(
            donutSegments([{ key: 'zero', count: 0, color: 'red' }])[0]
                ?.percentage,
        ).toBe(0);
        const segments = donutSegments([
            { key: 'a', count: 1, color: 'red' },
            { key: 'b', count: 3, color: 'blue' },
        ]);
        expect(
            segments.map(({ percentage, offset }) => [percentage, offset]),
        ).toEqual([
            [25, 0],
            [75, 25],
        ]);
        const metric = {
            ...kpi('items', 0, []),
            series: Array.from({ length: 8 }, (_, i) => ({
                date: '2027-01-0' + (i + 1),
                count: i === 0 ? 2 : 1,
            })),
            previous_series: Array.from({ length: 8 }, (_, i) => ({
                date: '2026-12-' + (24 + i),
                count: i === 7 ? 3 : 0,
            })),
        };
        expect(comparisonBuckets(metric)).toEqual([
            {
                start: '2027-01-01',
                end: '2027-01-07',
                previousStart: '2026-12-24',
                previousEnd: '2026-12-30',
                current: 8,
                previous: 0,
            },
            {
                start: '2027-01-08',
                end: '2027-01-08',
                previousStart: '2026-12-31',
                previousEnd: '2026-12-31',
                current: 1,
                previous: 3,
            },
        ]);
        expect(comparisonScale([0, 0])).toEqual({
            maximum: 4,
            ticks: [4, 3, 2, 1, 0],
        });
    });

    it('renders a ring legend with zero and exact counts and an empty period chart', async () => {
        const chart = {
            key: 'stock_status',
            slices: [
                { key: 'in_stock', count: 5, color: 'var(--success)' },
                { key: 'out_of_stock', count: 0, color: 'var(--warning)' },
            ],
        };
        const ring = await renderToString(
            createSSRApp({ render: () => h(DashboardRingChart, { chart }) }),
        );
        expect(ring).toContain('dashboard.detail.out_of_stock');
        expect(ring).toContain('100%');
        expect(ring).toContain('stroke-dasharray="100 0"');
        const trend = await renderToString(
            createSSRApp({
                render: () =>
                    h(DashboardPeriodChart, { kpis: [kpi('items', 0, [])] }),
            }),
        );
        expect(trend).toContain('dashboard.no_period_activity');
    });
});

it('counts custom calendar dates inclusively across year and leap-day boundaries', () => {
    expect(customRangeDays('2026-12-31', '2027-01-01')).toBe(2);
    expect(customRangeDays('2028-02-28', '2028-03-01')).toBe(3);
    expect(customRangeDays('2027-01-01', '2027-01-01')).toBe(1);
    expect(customRangeDays('2027-01-02', '2027-01-01')).toBe(0);
    expect(customRangeDays('', '2027-01-01')).toBe(0);
});

it('keeps KPI comparison signs, chart tooltips and equipment-only details', async () => {
    const metric: DashboardKpi = {
        key: 'equipments',
        count: 8,
        created: 4,
        previous_created: 2,
        series: [{ date: '2027-01-01', count: 4 }],
        previous_series: [{ date: '2026-12-31', count: 2 }],
        details: [{ key: 'shelfs', count: 12 }],
    };
    const render = (value: DashboardKpi) =>
        renderToString(
            createSSRApp({
                render: () =>
                    h(DashboardKpiCard, { organizationId: 20, metric: value }),
            }),
        );
    const equipment = await render(metric);
    expect(equipment).toContain('href="/equipments/20"');
    expect(equipment).toContain('dashboard.detail.shelfs');
    expect(equipment).toContain('2027-01-01: 4');
    expect(equipment).toMatch(/>\s*\+2<\/span>/);
    const items = await render({
        ...metric,
        key: 'items',
        previous_created: 4,
    });
    expect(items).not.toContain('dashboard.detail.shelfs');
    expect(items).toMatch(/>\s*0<\/span>/);
});
