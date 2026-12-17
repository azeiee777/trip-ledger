<?php

namespace Modules\Member\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PeoplePickRequest extends FormRequest
{
    use PicksPeople;

    protected $errorBag = 'pickPeople';

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('trip'));
    }

    public function rules(): array
    {
        $rules = $this->peopleRules();
        $rules['people'] = ['required_without:new_people', ...$rules['people']];

        return $rules;
    }

    public function messages(): array
    {
        return ['people.required_without' => 'Pick someone from your list or type a new name.'];
    }
}
