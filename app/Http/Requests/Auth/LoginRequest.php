<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

final class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => [
                'required',
                'email',
                'max:255'
            ],
            'password' => [
                'required',
                'max:255'
            ],
            'remember' => [
                'sometimes',
                'boolean'
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(input: [
            'email'    => prepareInput(value: $this->input(key: 'email')),
            'remember' => (bool) prepareInput(value: $this->input(key: 'remember')),
        ]);
    }
}
