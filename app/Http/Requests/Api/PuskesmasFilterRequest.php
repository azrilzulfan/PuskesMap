<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class PuskesmasFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (['igd_24jam', 'include_boundaries'] as $booleanField) {
            if ($this->has($booleanField) && $this->input($booleanField) !== null && $this->input($booleanField) !== '') {
                $parsed = filter_var($this->input($booleanField), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                if ($parsed !== null) {
                    $this->merge([$booleanField => $parsed]);
                }
            }
        }
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'kecamatan_id' => ['nullable', 'integer', 'exists:kecamatan,id'],
            'igd_24jam' => ['nullable', 'boolean'],
            'jam_operasional' => ['nullable', 'string', 'in:buka_sekarang,pagi,siang'],
            'kelengkapan_nakes' => ['nullable', 'string', 'in:Lengkap,Kurang Lengkap'],
            'tahun' => ['nullable', 'integer', 'min:2020', 'max:2100'],
            'include_boundaries' => ['nullable', 'boolean'],
        ];
    }
}
