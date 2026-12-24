import { describe, expect, it } from 'vite-plus/test';
import { cn } from '@/lib/utils';
import { buttonVariants } from '@/components/ui/button';

describe('shared button variants', () => {
    it('supports a compact pressed filter and a circular header action', () => {
        const filter = cn(
            buttonVariants({ variant: 'filter', size: 'filter' }),
        );
        expect(filter).toContain('aria-pressed:bg-card');
        expect(filter).toContain('h-auto');
        expect(filter).toContain('text-xs');
        const header = cn(
            buttonVariants({ variant: 'header', size: 'icon-sm' }),
        );
        expect(header).toContain('rounded-full');
        expect(header).toContain('size-8');
        expect(header).not.toContain('rounded-md');
    });

    it('supports full-height metric cards and non-filled destructive actions', () => {
        const card = cn(buttonVariants({ variant: 'card', size: 'auto' }));
        expect(card).toContain('items-stretch');
        expect(card).toContain('p-4');
        expect(card).toContain('whitespace-normal');
        const destructive = cn(
            buttonVariants({ variant: 'ghost-destructive', size: 'icon' }),
        );
        expect(destructive).toContain('text-destructive');
        expect(destructive).not.toContain('bg-destructive text-white');
    });
});
