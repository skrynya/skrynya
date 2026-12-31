/** Resolve print-only values and optional CSS fragments before embedding the stylesheet.
 * @page size/margin must be concrete values, not document custom properties.
 * All values are internal, validated print geometry or trusted CSS fragments.
 */
export function renderPrintCss(
    template: string,
    values: Readonly<Record<string, string>>,
): string {
    return template.replace(
        /var\(--print-([a-z0-9-]+)\)|\/\* @print:([a-z0-9-]+) \*\//g,
        (_, value: string | undefined, fragment: string | undefined) => {
            const key = value ?? fragment!;
            if (!Object.hasOwn(values, key)) {
                throw new Error(`Missing print CSS parameter: ${key}`);
            }
            return values[key];
        },
    );
}
