<?php

namespace App\Http\Requests;

use App\Services\Import\AlternativeImportService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ImportUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:2048', 'extensions:csv,txt,xlsx'],
            'policy' => ['required', Rule::in(array_keys(AlternativeImportService::POLICIES))],
        ];
    }

    public function attributes(): array
    {
        return ['file' => 'berkas', 'policy' => 'kebijakan konflik'];
    }

    public function messages(): array
    {
        return [
            'file.max' => 'Ukuran berkas maksimal 2 MB.',
            'file.extensions' => 'Berkas harus berformat CSV atau XLSX.',
        ];
    }
}