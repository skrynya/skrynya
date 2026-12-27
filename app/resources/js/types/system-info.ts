export type SystemInfoTone = 'success' | 'warning' | 'error' | 'neutral';

export type SystemInfoField = {
    key: string;
    label: string;
    value: string;
    tone: SystemInfoTone | null;
    icon?: string | null;
    darkIcon?: string | null;
};

export type SystemInfoMetric = {
    key: string;
    title: string;
    icon: string;
    value: string;
    detail: string;
    status: SystemInfoField | null;
    progress: number | null;
};

export type SystemInfoSection = {
    key: string;
    title: string;
    icon: string;
    darkIcon?: string | null;
    fields: SystemInfoField[];
};

export type SystemInfoSnapshot = {
    checkedAt: string;
    metrics: SystemInfoMetric[];
    sections: SystemInfoSection[];
};
