<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MateriaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('codigo')) {
            $this->merge(['codigo' => mb_strtoupper(trim((string) $this->input('codigo')))]);
        }
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:120'],
            'codigo' => ['nullable', 'string', 'max:20', Rule::unique('materias', 'codigo')->ignore($this->route('materia'))],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'profesores' => ['nullable', 'array'],
            'profesores.*' => ['integer', 'exists:profesores,id'],
        ];
    }

    /**
     * @return array{nombre: string, codigo: ?string, descripcion: ?string}
     */
    public function datos(): array
    {
        return $this->only(['nombre', 'codigo', 'descripcion']);
    }
}
