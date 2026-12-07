<?php

namespace App\Http\Requests;

use App\Models\Solicitud;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CrearSolicitudRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'asunto' => ['bail', 'required', 'string', 'min:5', 'max:120'],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'categoria' => ['sometimes', 'string', Rule::in(Solicitud::CATEGORIAS)],
        ];
    }

    public function messages(): array
    {
        return [
            'asunto.required' => 'El asunto es obligatorio.',
            'asunto.string' => 'El asunto debe ser texto.',
            'asunto.min' => 'El asunto debe tener al menos 5 caracteres.',
            'asunto.max' => 'El asunto no puede superar los 120 caracteres.',
            'descripcion.max' => 'La descripción no puede superar los 1000 caracteres.',
            'categoria.in' => 'La categoría debe ser soporte, devoluciones o reclamos.',
        ];
    }
}
