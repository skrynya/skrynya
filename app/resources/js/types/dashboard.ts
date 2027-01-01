export type DashboardCount = { key: string; count: number };
export type DashboardPoint = { date: string; count: number };
export type DashboardKpi = DashboardCount & {
    created: number;
    previous_created: number;
    series: DashboardPoint[];
    previous_series: DashboardPoint[];
    details: DashboardCount[];
};
export type DashboardDistribution = {
    key: string;
    rows: { id: number; name: string; count: number; color: string | null }[];
};
export type DashboardLocation = {
    id: number;
    name: string;
    code: string;
    icon: string;
    active: boolean;
    counts: DashboardCount[];
};
export type DashboardEvent = {
    id: number;
    entity: string;
    name: string;
    action: 'created' | 'updated';
    timestamp: string;
};
export type DashboardAlert = DashboardCount & {
    entity: string;
    severity: 'info' | 'warning';
};
export type DashboardReport = {
    location_id: number | null;
    days: number;
    custom_period: boolean;
    start_date: string;
    end_date: string;
    counts: DashboardCount[];
    kpis: DashboardKpi[];
    stock: { unit_id: number | null; unit: string | null; quantity: string }[];
    distributions: DashboardDistribution[];
    locations: DashboardLocation[];
    recent_activity: DashboardEvent[];
    alerts: DashboardAlert[];
};
