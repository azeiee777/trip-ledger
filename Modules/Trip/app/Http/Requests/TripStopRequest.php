<?php

namespace Modules\Trip\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Trip\Models\TripStop;

class TripStopRequest extends FormRequest
{
    protected $errorBag = 'stop';

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('trip'));
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'place_type' => ['required', Rule::in(array_keys(TripStop::TYPES))],
            'visit_date' => ['nullable', 'date', 'after_or_equal:2000-01-01', 'before:2100-01-01'],
            'visit_time' => ['nullable', 'date_format:H:i'],
            // The column holds 255 characters
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'estimated_cost' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999.99'],
            // Everyone on the trip sees the itinerary, so only shared expenses may be linked
            'expense_id' => ['nullable', 'integer', Rule::exists('expenses', 'id')
                ->where('trip_id', $this->route('trip')->id)
                ->where('approval_status', 'approved')
                ->whereNot('split_type', 'personal')
                ->whereNull('deleted_at')],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }

    public function messages(): array
    {
        return ['expense_id.exists' => 'Choose an approved group expense from this trip.'];
    }

    public function attributes(): array
    {
        return ['name' => 'place name', 'place_type' => 'type', 'visit_date' => 'date', 'visit_time' => 'time', 'expense_id' => 'linked expense'];
    }
}
