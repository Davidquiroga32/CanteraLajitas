<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Tope mensual de donaciones (solo administrador). Vacío o 0 quita el tope.
 */
class ActualizarTopeDonacionesRequest extends FormRequest
{
    protected $errorBag = 'tope';

    public function authorize(): bool
    {
        return $this->user()->can('admin');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tope' => ['nullable', 'integer', 'min:0', 'max:100000000000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $tope = $this->input('tope');

        $this->merge([
            // Quita solo el formato ("$ 10.000.000"); si queda texto, la validación lo rechaza.
            'tope' => is_string($tope) ? (preg_replace('/[\s$.,]/', '', $tope) ?: null) : $tope,
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'tope' => 'el tope mensual',
        ];
    }
}
