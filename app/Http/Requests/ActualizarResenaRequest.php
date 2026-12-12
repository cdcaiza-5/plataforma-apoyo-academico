<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ActualizarResenaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'texto' => ['nullable', 'string', 'min:10', 'max:3000'],
            'calificacion' => ['required', 'integer', 'between:1,5'],
        ];
    }
}
