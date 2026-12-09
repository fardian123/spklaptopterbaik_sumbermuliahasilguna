<?php

namespace App\Http\Requests;

use App\Enums\TargetSegment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AlternativeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $id = $this->route('alternative')?->id;

        return [
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9_-]+$/', Rule::unique('alternatives', 'code')->ignore($id)],
            'vendor' => ['required', 'string', 'max:100'],
            'product_title' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:50', Rule::unique('alternatives', 'sku')->ignore($id)],
            'processor' => ['required', 'string', 'max:100'],
            'ram_gb' => ['required', 'integer', 'min:1', 'max:4096'],
            'storage_gb' => ['required', 'integer', 'min:1', 'max:65535'],
            'gpu' => ['required', 'string', 'max:100'],
            'screen' => ['required', 'string', 'max:100'],
            'price_category' => ['required', 'string', Rule::exists('price_category_maps', 'category')],
            'actual_price' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'target_segment' => ['required', Rule::enum(TargetSegment::class)],
            'is_active' => ['nullable', 'boolean'],
            'needs_review' => ['nullable', 'boolean'],
            'review_note' => ['nullable', 'string', 'max:255'],
            'manual' => ['nullable', 'array'],
            'manual.*' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.regex' => 'Kode hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
            'target_segment.enum' => 'Segmen target harus salah satu dari lima pilihan yang tersedia.',
            'price_category.exists' => 'Kategori harga tidak dikenal. Pilih dari daftar.',
        ];
    }

    public function attributes(): array
    {
        return [
            'code' => 'kode',
            'vendor' => 'vendor',
            'product_title' => 'nama produk',
            'sku' => 'SKU',
            'processor' => 'prosesor',
            'ram_gb' => 'RAM',
            'storage_gb' => 'storage',
            'gpu' => 'kartu grafis',
            'screen' => 'layar',
            'price_category' => 'kategori harga',
            'actual_price' => 'harga aktual',
            'stock' => 'stok',
            'target_segment' => 'segmen target',
            'review_note' => 'catatan tinjauan',
        ];
    }
}