<?php

namespace App\Http\Requests;

use App\Enums\CriterionSource;
use App\Enums\CriterionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CriterionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $id = $this->route('criterion')?->id;

        return [
            'code' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9_-]+$/', Rule::unique('criteria', 'code')->ignore($id)],
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::enum(CriterionType::class)],
            'source_attribute' => ['required', Rule::enum(CriterionSource::class)],
            'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['code.regex' => 'Kode hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.'];
    }

    public function attributes(): array
    {
        return [
            'code' => 'kode',
            'name' => 'nama kriteria',
            'type' => 'tipe',
            'source_attribute' => 'sumber atribut',
            'description' => 'deskripsi',
            'sort_order' => 'urutan',
        ];
    }
}