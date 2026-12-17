<?php

namespace Modules\Trip\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Member\Http\Requests\PicksPeople;
use Modules\Trip\Models\Trip;

class TripRequest extends FormRequest
{
    use PicksPeople;

    public function authorize(): bool
    {
        return ! $this->route('trip') || $this->user()->can('update', $this->route('trip'));
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'destination' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'trip_type' => ['required', Rule::in(array_keys(Trip::TYPES))],
            'status' => ['required', Rule::in(array_keys(Trip::STATUSES))],
            'start_date' => ['nullable', 'date', 'after_or_equal:2000-01-01', 'before:2100-01-01'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date', 'before:2100-01-01'],
            ...($this->route('trip') ? [] : $this->peopleRules()),
        ];
    }

    /** Columns of the trip itself, without the people picked for it. */
    public function tripData(): array
    {
        return $this->safe()->except(['people', 'new_people', 'invite']);
    }

    public function messages(): array
    {
        return ['end_date.after_or_equal' => 'The end date cannot be before the start date.'];
    }

    public function attributes(): array
    {
        return ['name' => 'trip name', 'trip_type' => 'type'];
    }
}
