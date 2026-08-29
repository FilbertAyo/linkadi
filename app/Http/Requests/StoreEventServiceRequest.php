<?php

namespace App\Http\Requests;

use App\Rules\ValidPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class StoreEventServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $email = trim((string) $this->input('email'));

        $this->merge([
            'name' => trim((string) $this->input('name')),
            'phone' => preg_replace('/[\s\-]+/', '', (string) $this->input('phone')) ?? '',
            'email' => $email === '' ? null : $email,
            'package' => trim((string) $this->input('package')),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'string', 'max:20', new ValidPhoneNumber],
            'email' => ['nullable', 'email', 'max:120'],
            'package' => ['required', 'string', 'max:120'],
        ];
    }
}
