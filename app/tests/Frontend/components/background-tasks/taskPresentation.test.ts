import { describe, expect, it } from 'vite-plus/test';
import {
    duration,
    relativeNextRun,
    runDuration,
    runTimingMetrics,
} from '@/components/background-tasks/taskPresentation';

describe('task presentation', () => {
    it('formats missing and elapsed durations without inventing a value', () => {
        expect(duration(null, 's')).toBe('—');
        expect(duration(1250, 'с')).toBe('1.25 с');
        expect(duration(63000, 's')).toBe('1:03');
    });
    it('shows the actual relative time for an RRULE or cron occurrence', () => {
        const now = Date.parse('2027-01-01T09:00:00Z');
        expect(relativeNextRun(null, 'en', now)).toBeNull();
        expect(relativeNextRun('invalid', 'en', now)).toBeNull();
        expect(relativeNextRun('2027-01-01T10:01:00Z', 'en', now)).toContain(
            '1 hr',
        );
        expect(relativeNextRun('2027-01-01T09:15:00Z', 'en', now)).toContain(
            '15 min',
        );
    });
});

it('uses the live duration only for active runs and falls back for invalid timestamps', () => {
    const now = Date.parse('2027-01-01T09:00:05Z');
    const running = {
        status: 'running' as const,
        started_at: '2027-01-01T09:00:00Z',
        duration_ms: null,
    };
    expect(runDuration(running, now, 's')).toBe('5.00 s');
    expect(
        runDuration(
            { ...running, status: 'completed', duration_ms: 2000 },
            now,
            's',
        ),
    ).toBe('2.00 s');
    expect(runDuration({ ...running, started_at: 'invalid' }, now, 's')).toBe(
        '—',
    );
});

it('preserves timing metric order and missing values for the run details', () => {
    expect(
        runTimingMetrics(
            {
                created_at: '2027-01-01T09:00:00Z',
                started_at: null,
                finished_at: null,
                duration_ms: null,
            },
            (value) => value ?? 'not set',
            's',
        ),
    ).toEqual([
        { key: 'created_at', value: '2027-01-01T09:00:00Z' },
        { key: 'started_at', value: 'not set' },
        { key: 'finished_at', value: 'not set' },
        { key: 'duration', value: '—' },
    ]);
});
