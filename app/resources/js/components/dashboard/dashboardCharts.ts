import type { DashboardKpi, DashboardReport } from '@/types/dashboard';

export type ChartSlice = { key: string; count: number; color: string };
export type StateChart = { key: string; slices: ChartSlice[] };

const colors: Record<string, string> = {
    in_stock: 'var(--success)',
    out_of_stock: 'var(--warning)',
    negative_stock: 'var(--destructive)',
    virtual_bundles: 'var(--chart-3)',
    occupied: 'var(--workspace-brand, #0369a1)',
    empty_active: 'var(--success)',
    active: 'var(--success)',
    inactive: 'var(--muted-foreground)',
    available: 'var(--success)',
    attached: 'var(--workspace-brand, #0369a1)',
    bundled: 'var(--chart-3)',
    maintenance: 'var(--warning)',
    retired: 'var(--muted-foreground)',
    with_barcode: 'var(--workspace-brand, #0369a1)',
    without_barcode: 'var(--warning)',
};
function slice(key: string, count: number): ChartSlice {
    return { key, count, color: colors[key] ?? 'var(--chart-2)' };
}

export function stateCharts(report: DashboardReport): StateChart[] {
    const result: StateChart[] = [];
    for (const metric of report.kpis) {
        const details = Object.fromEntries(
            metric.details.map(({ key, count }) => [key, count]),
        );
        if (metric.key === 'items') {
            if (details.in_stock !== undefined) {
                result.push({
                    key: 'stock_status',
                    slices: [
                        slice('in_stock', details.in_stock),
                        slice('out_of_stock', details.out_of_stock ?? 0),
                        slice('virtual_bundles', details.virtual_bundles ?? 0),
                        ...(details.negative_stock
                            ? [slice('negative_stock', details.negative_stock)]
                            : []),
                    ],
                });
            }
            const missing =
                report.alerts.find(({ key }) => key === 'missing_barcode')
                    ?.count ?? 0;
            result.push({
                key: 'barcode_coverage',
                slices: [
                    slice('with_barcode', Math.max(0, metric.count - missing)),
                    slice('without_barcode', missing),
                ],
            });
        } else if (
            metric.key === 'containers' &&
            details.active !== undefined
        ) {
            result.push({
                key: 'container_status',
                slices: [
                    ...(details.occupied === undefined
                        ? [slice('active', details.active)]
                        : [
                              slice('occupied', details.occupied),
                              slice(
                                  'empty_active',
                                  Math.max(
                                      0,
                                      details.active - details.occupied,
                                  ),
                              ),
                          ]),
                    slice(
                        'inactive',
                        Math.max(0, metric.count - details.active),
                    ),
                ],
            });
        } else if (metric.key === 'serial_numbers' && metric.details.length) {
            result.push({
                key: 'serial_status',
                slices: metric.details.map(({ key, count }) =>
                    slice(key, count),
                ),
            });
        }
    }
    return result;
}

export function donutSegments(slices: ChartSlice[]) {
    const total = slices.reduce((sum, row) => sum + row.count, 0);
    let offset = 0;
    return slices.map((row) => {
        const percentage = total > 0 ? (row.count / total) * 100 : 0;
        const segment = { ...row, percentage, offset };
        offset += percentage;
        return segment;
    });
}

export function comparisonBuckets(metric: DashboardKpi) {
    const interval =
        metric.series.length > 7
            ? Math.max(7, Math.ceil(metric.series.length / 91) * 7)
            : 1;
    const buckets = [];
    for (let i = 0; i < metric.series.length; i += interval) {
        const current = metric.series.slice(i, i + interval);
        const previous = metric.previous_series.slice(i, i + interval);
        buckets.push({
            start: current[0]!.date,
            end: current[current.length - 1]!.date,
            previousStart: previous[0]?.date ?? '',
            previousEnd: previous[previous.length - 1]?.date ?? '',
            current: current.reduce((sum, point) => sum + point.count, 0),
            previous: previous.reduce((sum, point) => sum + point.count, 0),
        });
    }
    return buckets;
}

export function comparisonScale(values: number[]) {
    const maximum = Math.max(1, ...values);
    const step = Math.max(1, Math.ceil(maximum / 4));
    return { maximum: step * 4, ticks: [4, 3, 2, 1, 0].map((n) => n * step) };
}

export function shortDate(date: string) {
    return date.slice(8, 10) + '.' + date.slice(5, 7);
}
