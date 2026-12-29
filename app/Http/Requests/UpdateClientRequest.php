<?php

namespace App\Http\Requests;

use App\Models\Client;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('client')) ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var Client|null $client */
        $client = $this->route('client');

        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => [
                'required',
                'string',
                'email',
                'max:150',
                Rule::unique('clients', 'email')->ignore($client),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'company_address' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Please enter the client name.',
            'name.string' => 'Client name must be a valid text value.',
            'name.max' => 'Client name may not exceed 150 characters.',
            'email.required' => 'Please enter the client email address.',
            'email.string' => 'Email address must be a valid text value.',
            'email.email' => 'Please enter a valid email address.',
            'email.max' => 'Email address may not exceed 150 characters.',
            'email.unique' => 'This email address is already registered to another client.',
            'phone.string' => 'Phone number must be a valid text value.',
            'phone.max' => 'Phone number may not exceed 30 characters.',
            'company_address.string' => 'Company address must be a valid text value.',
            'company_address.max' => 'Company address may not exceed 1,000 characters.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'client name',
            'email' => 'email address',
            'phone' => 'phone number',
            'company_address' => 'company address',
        ];
    }
}
