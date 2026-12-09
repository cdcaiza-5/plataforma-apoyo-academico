<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PerfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['name' => trim((string) $this->input('name'))]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[\pL\pN._-]+$/u', Rule::unique('users', 'name')->ignore($this->user()->id)],
        ];
    }

    public function messages(): array
    {
        return [
            'name.regex' => 'El nombre de usuario solo puede tener letras, números, puntos, guiones y guiones bajos (sin espacios).',
            'name.unique' => 'Ese nombre de usuario ya está en uso.',
        ];
    }
}
