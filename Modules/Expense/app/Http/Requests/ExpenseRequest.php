<?php

namespace Modules\Expense\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Modules\Core\Support\Currencies;
use Modules\Core\Support\Money;
use Modules\Expense\Models\Expense;
use Modules\Expense\Support\Receipts;
use Modules\Trip\Models\CarGroup;
use Modules\Trip\Models\Trip;

/** Validates creating (trip route) and editing (expense route) an expense. */
class ExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->expense()
            ? $this->user()->can('update', $this->expense())
            : $this->user()->can('addExpense', $this->trip());
    }

    public function trip(): Trip
    {
        return $this->route('trip') ?? $this->expense()->trip;
    }

    public function expense(): ?Expense
    {
        return $this->route('expense');
    }

    /**
     * Paid in another currency: the rupee amount is worked out here, from the
     * amount and the rate, so it never depends on what the browser sent.
     */
    protected function prepareForValidation(): void
    {
        $currency = strtoupper((string) $this->input('currency', 'INR'));

        if ($currency === '' || $currency === 'INR') {
            $this->merge(['currency' => null, 'original_amount' => null, 'exchange_rate' => null]);

            return;
        }

        $this->merge(['currency' => $currency]);

        if (is_numeric($this->input('original_amount')) && is_numeric($this->input('exchange_rate'))
            && $this->input('original_amount') > 0 && $this->input('exchange_rate') > 0) {
            $this->merge(['amount' => Currencies::toRupees($this->input('original_amount'), $this->input('exchange_rate'))]);
        }
    }

    public function rules(): array
    {
        $inThisTrip = fn (string $table) => Rule::exists($table, 'id')->where('trip_id', $this->trip()->id);

        return [
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999.99'],
            'expense_date' => ['required', 'date', 'after_or_equal:2000-01-01', 'before:2100-01-01'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'paid_by_member_id' => ['required', 'integer', $inThisTrip('trip_members')],
            'split_type' => ['required', Rule::in(array_keys(Expense::SPLIT_TYPES))],
            'car_group_id' => ['nullable', 'required_if:split_type,per_car', 'integer', $inThisTrip('car_groups')],
            'note' => ['nullable', 'string', 'max:500'],
            'receipt' => Receipts::RULES,
            'currency' => ['nullable', Rule::in(Currencies::codes())],
            'original_amount' => ['nullable', 'required_with:currency', 'numeric', 'decimal:0,2', 'min:0.01', 'max:999999999999.99'],
            'exchange_rate' => ['nullable', 'required_with:currency', 'numeric', 'decimal:0,6', 'min:0.000001', 'max:99999999'],
            'remove_receipt' => ['nullable', 'boolean'],
            'splits' => ['nullable', 'array'],
            'splits.*' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999.99'],
        ];
    }

    public function messages(): array
    {
        return [
            'paid_by_member_id.required' => 'Choose who paid for this expense.',
            'paid_by_member_id.exists' => 'The person who paid must be part of this trip.',
            'car_group_id.required_if' => 'Choose which car group shares this expense.',
            'car_group_id.exists' => 'That car group is not part of this trip.',
            'amount.decimal' => 'Use at most two decimal places.',
            'splits.*.decimal' => 'Use at most two decimal places for each person.',
            'splits.*.numeric' => 'Each share must be a number.',
            'splits.*.min' => 'A share cannot be negative.',
            'receipt.max' => 'The receipt can be at most 8 MB.',
            'original_amount.required_with' => 'Enter the amount in the currency you paid in.',
            'exchange_rate.required_with' => 'Enter how many rupees one unit of that currency cost.',
            'exchange_rate.decimal' => 'Use at most six decimal places for the rate.',
            'receipt.mimes' => 'Attach a photo (JPG, PNG, WebP or HEIC) or a PDF.',
            'receipt.uploaded' => 'The receipt did not upload. Try a smaller photo.',
        ];
    }

    public function attributes(): array
    {
        return [
            'expense_date' => 'date',
            'paid_by_member_id' => 'paid by',
            'category_id' => 'category',
            'car_group_id' => 'car group',
            'original_amount' => 'amount',
            'exchange_rate' => 'rate',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isEmpty()) {
                $this->checkSplits($validator);
            }
        }];
    }

    private function checkSplits(Validator $validator): void
    {
        $type = $this->input('split_type');
        $splits = $this->splits();

        if ($splits !== []) {
            $known = $this->trip()->members()->whereIn('id', array_keys($splits))->count();

            if ($known !== count($splits)) {
                $validator->errors()->add('splits', 'Everyone in the split must be part of this trip.');

                return;
            }
        }

        $total = array_sum(array_map(Money::toMinor(...), $splits));

        $message = match ($type) {
            // The form always submits its checkboxes, so nothing ticked means
            // nobody was chosen. API callers may omit splits to mean everyone.
            'equal' => $splits === [] && $this->has('_form') ? 'Choose at least one person to split with.' : null,
            'custom' => $total !== ($amount = Money::toMinor($this->input('amount')))
                ? sprintf(
                    'The amounts add up to %s, but the expense is %s.',
                    Money::format(Money::fromMinor($total)),
                    Money::format(Money::fromMinor($amount)),
                ) : null,
            'percentage' => $total !== 10000
                ? sprintf('The percentages add up to %s%%. They must total exactly 100%%.', rtrim(rtrim(number_format($total / 100, 2), '0'), '.'))
                : null,
            'per_car' => $this->trip()->members()
                ->whereIn('id', $this->carGroup()?->member_ids ?? [])
                ->where(fn ($q) => $q->where('is_active', true)->orWhereIn('id', $this->expense()?->splits()->pluck('trip_member_id') ?? []))
                ->doesntExist() ? 'That car group has no active members.' : null,
            default => null,
        };

        if ($message) {
            $validator->errors()->add($type === 'per_car' ? 'car_group_id' : 'splits', $message);
        }
    }

    /**
     * Shares keyed by member ID, without the blanks.
     *
     * @return array<int, string>
     */
    public function splits(): array
    {
        if (! in_array($this->input('split_type'), ['equal', 'custom', 'percentage'], true)) {
            return [];
        }

        return array_filter((array) $this->input('splits', []), fn ($value) => $value !== null && $value !== '');
    }

    public function carGroup(): ?CarGroup
    {
        return $this->input('split_type') === 'per_car'
            ? $this->trip()->carGroups()->find($this->input('car_group_id'))
            : null;
    }

    /** Column values for the expense itself. */
    public function expenseData(): array
    {
        return [
            ...$this->safe()->except(['splits', 'receipt', 'remove_receipt']),
            'car_group_id' => $this->carGroup()?->id,
        ];
    }
}
