<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RecursoRequest extends FormRequest
{
    use ReglasArchivos;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'materia_id' => ['required', 'integer', 'min:1'],
            'titulo' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            ...$this->reglasArchivos(obligatorio: true),
        ];
    }

    public function messages(): array
    {
        return [
            'materia_id.required' => 'Selecciona la materia del recurso.',
            'archivos.required' => 'Adjunta al menos un archivo PDF, JPG o PNG.',
        ];
    }
}
