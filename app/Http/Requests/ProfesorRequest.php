<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProfesorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:120'],
            'departamento' => ['nullable', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'materias' => ['nullable', 'array'],
            'materias.*' => ['integer', 'exists:materias,id'],
        ];
    }

    /**
     * @return array{nombre: string, departamento: ?string, descripcion: ?string}
     */
    public function datos(): array
    {
        return $this->only(['nombre', 'departamento', 'descripcion']);
    }
}
