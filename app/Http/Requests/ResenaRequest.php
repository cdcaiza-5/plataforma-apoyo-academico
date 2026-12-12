<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResenaRequest extends FormRequest
{
    use ReglasArchivos;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * El formulario web envía un solo campo "objetivo" (p. ej. "profesor-4");
     * la API envía "tipo" y "objetivo_id" por separado.
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('objetivo') && preg_match('/^(profesor|materia)-(\d+)$/', (string) $this->input('objetivo'), $partes)) {
            $this->merge(['tipo' => $partes[1], 'objetivo_id' => (int) $partes[2]]);
        }
    }

    public function rules(): array
    {
        return [
            'objetivo' => ['sometimes', 'nullable', 'string'],
            'tipo' => ['required', 'in:profesor,materia'],
            'objetivo_id' => ['required', 'integer', 'min:1'],
            'profesor_id' => ['nullable', 'integer', 'min:1', 'prohibited_unless:tipo,materia'],
            'texto' => ['nullable', 'string', 'min:10', 'max:3000'],
            'calificacion' => ['required', 'integer', 'between:1,5'],
            'anonima' => ['sometimes', 'boolean'],
            ...$this->reglasArchivos(obligatorio: false),
        ];
    }

    public function messages(): array
    {
        return [
            'tipo.required' => 'Selecciona el profesor o la materia que vas a reseñar.',
            'objetivo_id.required' => 'Selecciona el profesor o la materia que vas a reseñar.',
            'calificacion.required' => 'Elige una calificación de 1 a 5 estrellas.',
        ];
    }
}
