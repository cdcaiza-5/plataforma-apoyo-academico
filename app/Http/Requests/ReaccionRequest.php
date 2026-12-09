<?php

namespace App\Http\Requests;

use App\Enums\TipoReaccion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReaccionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tipo' => ['required', Rule::enum(TipoReaccion::class)],
        ];
    }
}
