export const dimensionAxes = ['width', 'length', 'height'] as const;
export const dimensionKeys = [...dimensionAxes, 'unit'] as const;

export type DimensionAxis = (typeof dimensionAxes)[number];
export type DimensionKey = (typeof dimensionKeys)[number];
export type DimensionValue = Record<DimensionAxis, string | null> & {
    unit: string;
};
