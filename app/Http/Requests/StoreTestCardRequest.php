<?php

namespace App\Http\Requests;

use App\Rules\ValidPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class StoreTestCardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'phone' => preg_replace('/[\s\-]+/', '', (string) $this->input('phone')) ?? '',
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:40'],
            'phone' => ['required', 'string', 'max:20', new ValidPhoneNumber],
        ];
    }
}
