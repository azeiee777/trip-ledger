<?php

namespace Modules\Expense\Support;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Modules\Expense\Models\Expense;

/**
 * Search, filters and sorting shared by every expense table and its CSV export,
 * so a filtered view always exports exactly what is on screen.
 */
class ExpenseFilters
{
    public const SORTS = ['date' => 'expense_date', 'title' => 'title', 'amount' => 'amount'];

    public readonly string $search;

    public readonly ?int $category;

    public readonly ?int $trip;

    public readonly ?int $payer;

    public readonly ?string $status;

    public readonly ?string $split;

    public readonly bool $mine;

    public readonly ?CarbonImmutable $from;

    public readonly ?CarbonImmutable $to;

    public readonly string $sort;

    public readonly string $direction;

    public function __construct(Request $request)
    {
        $text = fn (string $key) => is_string($request->query($key)) ? trim($request->query($key)) : '';
        $id = fn (string $key) => ctype_digit($text($key)) ? (int) $text($key) : null;
        $oneOf = fn (string $key, array $allowed) => in_array($text($key), $allowed, true) ? $text($key) : null;

        $this->search = mb_substr($text('q'), 0, 100);
        $this->category = $id('category');
        $this->trip = $id('trip');
        $this->payer = $id('payer');
        $this->status = $oneOf('status', array_keys(Expense::STATUSES));
        $this->split = $oneOf('split', array_keys(Expense::SPLIT_TYPES));
        $this->mine = $text('mine') === '1';

        [$from, $to] = [self::date($text('from')), self::date($text('to'))];
        [$this->from, $this->to] = $from && $to && $from->gt($to) ? [$to, $from] : [$from, $to];

        $this->sort = $oneOf('sort', array_keys(self::SORTS)) ?? 'date';
        $this->direction = $oneOf('dir', ['asc', 'desc']) ?? ($this->sort === 'title' ? 'asc' : 'desc');
    }

    public static function date(?string $value): ?CarbonImmutable
    {
        if (! $value || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) || ! checkdate((int) substr($value, 5, 2), (int) substr($value, 8, 2), (int) substr($value, 0, 4))) {
            return null;
        }

        return CarbonImmutable::createFromFormat('!Y-m-d', $value);
    }

    public function apply(Builder $query, User $user): Builder
    {
        return $query
            ->when($this->search !== '', function ($q) {
                $term = '%'.addcslashes($this->search, '%_\\').'%';
                $q->where(fn ($w) => $w->where('title', 'like', $term)->orWhere('note', 'like', $term));
            })
            ->when($this->trip, fn ($q, $id) => $q->where('trip_id', $id))
            ->when($this->category, fn ($q, $id) => $q->where('category_id', $id))
            ->when($this->payer, fn ($q, $id) => $q->where('paid_by_member_id', $id))
            ->when($this->status, fn ($q, $status) => $q->where('approval_status', $status))
            ->when($this->split, fn ($q, $split) => $q->where('split_type', $split))
            ->when($this->mine, fn ($q) => $q->whereHas('paidByMember', fn ($m) => $m->where('user_id', $user->id)))
            ->when($this->from, fn ($q, $date) => $q->where('expense_date', '>=', $date->startOfDay()))
            ->when($this->to, fn ($q, $date) => $q->where('expense_date', '<=', $date->endOfDay()));
    }

    public function order(Builder $query): Builder
    {
        return $query->orderBy(self::SORTS[$this->sort], $this->direction)->orderBy('id', $this->direction);
    }

    public function active(): bool
    {
        return $this->search !== '' || $this->category || $this->trip || $this->payer
            || $this->status || $this->split || $this->mine || $this->from || $this->to;
    }
}
