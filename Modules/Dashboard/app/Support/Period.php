<?php

namespace Modules\Dashboard\Support;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Modules\Core\Support\LocalTime;
use Modules\Expense\Support\ExpenseFilters;

/** The reporting period picked on the dashboard and the reports page. */
class Period
{
    public const OPTIONS = ['all' => 'All time', 'month' => 'This month', 'quarter' => 'This quarter', 'year' => 'This year', 'custom' => 'Custom'];

    private function __construct(
        public readonly string $key,
        public readonly ?CarbonImmutable $from,
        public readonly ?CarbonImmutable $to,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $key = is_string($request->query('period')) && array_key_exists($request->query('period'), self::OPTIONS) ? $request->query('period') : 'all';
        $now = LocalTime::now();

        if ($key === 'custom') {
            $date = fn (string $name) => ExpenseFilters::date(is_string($request->query($name)) ? $request->query($name) : null);
            [$from, $to] = [$date('from'), $date('to')];

            if (! $from && ! $to) {
                return new self('all', null, null);
            }

            return $from && $to && $from->gt($to) ? new self($key, $to, $from) : new self($key, $from, $to);
        }

        return match ($key) {
            'month' => new self($key, $now->startOfMonth(), $now->endOfMonth()),
            'quarter' => new self($key, $now->startOfQuarter(), $now->endOfQuarter()),
            'year' => new self($key, $now->startOfYear(), $now->endOfYear()),
            default => new self('all', null, null),
        };
    }

    public function apply(Builder $query, string $column = 'expense_date'): Builder
    {
        return $query
            ->when($this->from, fn ($q) => $q->where($column, '>=', $this->from->startOfDay()->toDateTimeString()))
            ->when($this->to, fn ($q) => $q->where($column, '<=', $this->to->endOfDay()->toDateTimeString()));
    }

    public function label(): string
    {
        return match (true) {
            $this->key === 'all' => 'All time',
            $this->from && $this->to => $this->from->format('j M Y').' – '.$this->to->format('j M Y'),
            (bool) $this->from => 'Since '.$this->from->format('j M Y'),
            default => 'Until '.$this->to->format('j M Y'),
        };
    }

    /** Query string that keeps this period when linking to a list of expenses. */
    public function query(): array
    {
        return array_filter(['from' => $this->from?->toDateString(), 'to' => $this->to?->toDateString()]);
    }
}
