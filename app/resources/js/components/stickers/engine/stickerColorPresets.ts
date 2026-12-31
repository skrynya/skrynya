export interface ThemePalette {
    primary?: string;
    hex?: string;
    text: string;
    border: string;
    badge: string;
    textClass: string;
}

export interface ColorPreset {
    name: string;
    key: string;
    hex: string;
    text: string;
    border: string;
    badge: string;
    textClass: string;
}

export const COLOR_PRESETS: ColorPreset[] = [
    {
        name: 'Sky',
        key: 'sky',
        hex: '#0284c7',
        text: '#0369a1',
        border: 'border-sky-500',
        badge: 'bg-sky-600 text-white',
        textClass: 'text-sky-900 dark:text-sky-200',
    },
    {
        name: 'Blue',
        key: 'blue',
        hex: '#2563eb',
        text: '#1d4ed8',
        border: 'border-blue-500',
        badge: 'bg-blue-600 text-white',
        textClass: 'text-blue-900 dark:text-blue-200',
    },
    {
        name: 'Indigo',
        key: 'indigo',
        hex: '#4f46e5',
        text: '#4338ca',
        border: 'border-indigo-500',
        badge: 'bg-indigo-600 text-white',
        textClass: 'text-indigo-900 dark:text-indigo-200',
    },
    {
        name: 'Purple',
        key: 'purple',
        hex: '#7c3aed',
        text: '#6d28d9',
        border: 'border-purple-500',
        badge: 'bg-purple-600 text-white',
        textClass: 'text-purple-900 dark:text-purple-200',
    },
    {
        name: 'Fuchsia',
        key: 'fuchsia',
        hex: '#c026d3',
        text: '#a21caf',
        border: 'border-fuchsia-500',
        badge: 'bg-fuchsia-600 text-white',
        textClass: 'text-fuchsia-900 dark:text-fuchsia-200',
    },
    {
        name: 'Pink',
        key: 'pink',
        hex: '#db2777',
        text: '#be185d',
        border: 'border-pink-500',
        badge: 'bg-pink-600 text-white',
        textClass: 'text-pink-900 dark:text-pink-200',
    },
    {
        name: 'Rose',
        key: 'rose',
        hex: '#e11d48',
        text: '#be123c',
        border: 'border-rose-500',
        badge: 'bg-rose-600 text-white',
        textClass: 'text-rose-900 dark:text-rose-200',
    },
    {
        name: 'Red',
        key: 'red',
        hex: '#dc2626',
        text: '#b91c1c',
        border: 'border-red-500',
        badge: 'bg-red-600 text-white',
        textClass: 'text-red-900 dark:text-red-200',
    },
    {
        name: 'Orange',
        key: 'orange',
        hex: '#ea580c',
        text: '#c2410c',
        border: 'border-orange-500',
        badge: 'bg-orange-600 text-white',
        textClass: 'text-orange-900 dark:text-orange-200',
    },
    {
        name: 'Amber',
        key: 'amber',
        hex: '#d97706',
        text: '#b45309',
        border: 'border-amber-500',
        badge: 'bg-amber-600 text-white',
        textClass: 'text-amber-900 dark:text-amber-200',
    },
    {
        name: 'Yellow',
        key: 'yellow',
        hex: '#ca8a04',
        text: '#a16207',
        border: 'border-yellow-500',
        badge: 'bg-yellow-600 text-white',
        textClass: 'text-yellow-900 dark:text-yellow-200',
    },
    {
        name: 'Lime',
        key: 'lime',
        hex: '#65a30d',
        text: '#4d7c0f',
        border: 'border-lime-500',
        badge: 'bg-lime-600 text-white',
        textClass: 'text-lime-900 dark:text-lime-200',
    },
    {
        name: 'Green',
        key: 'green',
        hex: '#16a34a',
        text: '#15803d',
        border: 'border-green-500',
        badge: 'bg-green-600 text-white',
        textClass: 'text-green-900 dark:text-green-200',
    },
    {
        name: 'Emerald',
        key: 'emerald',
        hex: '#059669',
        text: '#047857',
        border: 'border-emerald-500',
        badge: 'bg-emerald-600 text-white',
        textClass: 'text-emerald-900 dark:text-emerald-200',
    },
    {
        name: 'Teal',
        key: 'teal',
        hex: '#0d9488',
        text: '#0f766e',
        border: 'border-teal-500',
        badge: 'bg-teal-600 text-white',
        textClass: 'text-teal-900 dark:text-teal-200',
    },
    {
        name: 'Cyan',
        key: 'cyan',
        hex: '#0891b2',
        text: '#0e7490',
        border: 'border-cyan-500',
        badge: 'bg-cyan-600 text-white',
        textClass: 'text-cyan-900 dark:text-cyan-200',
    },
    {
        name: 'Slate',
        key: 'slate',
        hex: '#475569',
        text: '#334155',
        border: 'border-slate-500',
        badge: 'bg-slate-600 text-white',
        textClass: 'text-slate-900 dark:text-slate-200',
    },
];
