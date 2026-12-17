<?php

namespace Modules\Member\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\Member\Models\Person;

class PersonRequest extends FormRequest
{
    protected $errorBag = 'person';

    public function authorize(): bool
    {
        return ! $this->route('person') || $this->user()->can('update', $this->route('person'));
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('people', 'email')
                ->where('created_by', $this->user()->id)->whereNull('user_id')->ignore($this->route('person'))],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+()\-\s]+$/'],
            'upi_id' => ['nullable', 'string', 'max:100', 'regex:/^[\w.\-]+@[\w.\-]+$/'],
            'city' => ['nullable', 'string', 'max:100'],
            'food_preference' => ['nullable', Rule::in(array_keys(Person::FOOD))],
            'emergency_contact' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'Someone in your list already has this email.',
            'phone.regex' => 'Enter a phone number using digits, spaces, + or -.',
            'upi_id.regex' => 'Enter a UPI ID like name@bank.',
        ];
    }
}
