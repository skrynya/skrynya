<?php

namespace App\Services\Dashboard;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final readonly class DashboardPeriod
{
    public const array DAYS = [7, 30, 90];

    public const int MAX_CUSTOM_DAYS = 366;

    public function __construct(public int $days, public CarbonImmutable $end, public bool $custom = false) {}

    public static function fromRequest(Request $request): self
    {
        $data = $request->validate([
            'days' => ['nullable', 'integer', Rule::in(self::DAYS), 'prohibits:start_date,end_date'],
            'start_date' => ['nullable', 'required_with:end_date', 'date_format:Y-m-d', 'before_or_equal:today'],
            'end_date' => ['nullable', 'required_with:start_date', 'date_format:Y-m-d', 'after_or_equal:start_date', 'before_or_equal:today'],
        ]);

        if (isset($data['start_date'], $data['end_date'])) {
            $start = CarbonImmutable::parse($data['start_date'])->startOfDay();
            $end = CarbonImmutable::parse($data['end_date'])->startOfDay();
            $days = (int) $start->diffInDays($end) + 1;
            if ($days > self::MAX_CUSTOM_DAYS) {
                throw ValidationException::withMessages(['end_date' => __('dashboard.custom_range_limit', ['count' => self::MAX_CUSTOM_DAYS])]);
            }

            return new self($days, $end, custom: true);
        }

        return new self((int) ($data['days'] ?? 30), CarbonImmutable::today());
    }

    public function start(): CarbonImmutable
    {
        return $this->end->subDays($this->days - 1);
    }
}
