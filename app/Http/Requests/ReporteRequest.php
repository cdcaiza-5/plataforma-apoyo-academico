<?php

namespace App\Http\Requests;

use App\Enums\MotivoReporte;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReporteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tipo' => ['required', 'in:resena,comentario'],
            'id' => ['required', 'integer', 'min:1'],
            'motivo' => ['required', Rule::enum(MotivoReporte::class)],
            'detalle' => ['nullable', 'string', 'max:500'],
        ];
    }
}
