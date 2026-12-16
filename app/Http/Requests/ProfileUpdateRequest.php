<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+()\-\s]+$/'],
            'upi_id' => ['nullable', 'string', 'max:100', 'regex:/^[\w.\-]+@[\w.\-]+$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a phone number using digits, spaces, + or -.',
            'upi_id.regex' => 'Enter a UPI ID like name@bank.',
        ];
    }
}
