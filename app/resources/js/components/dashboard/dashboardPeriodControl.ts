export const MAX_CUSTOM_DAYS = 366;

export type DashboardPeriodQuery =
    | { days: number }
    | { start_date: string; end_date: string };

export function customRangeDays(start: string, end: string): number {
    if (!start || !end) return 0;
    return Math.round((Date.parse(end) - Date.parse(start)) / 86_400_000) + 1;
}
