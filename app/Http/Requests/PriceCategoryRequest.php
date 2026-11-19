<?php

namespace App\Http\Requests;

use App\Models\PriceCategoryMap;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class PriceCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'min_price' => ['required', 'integer', 'min:0', 'max:10000000000'],
            'max_price' => ['nullable', 'integer', 'min:0', 'max:10000000000'],
            'is_reviewed' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['min_price' => 'batas bawah', 'max_price' => 'batas atas'];
    }

    public function messages(): array
    {
        return [
            'min_price.required' => 'Batas bawah wajib diisi.',
            'min_price.integer' => 'Batas bawah harus berupa bilangan bulat Rupiah.',
            'min_price.min' => 'Batas bawah tidak boleh negatif.',
            'max_price.integer' => 'Batas atas harus berupa bilangan bulat Rupiah.',
            'max_price.min' => 'Batas atas tidak boleh negatif.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var PriceCategoryMap $current */
            $current = $this->route('priceCategory');
            $min = (int) $this->input('min_price');
            $max = $this->filled('max_price') ? (int) $this->input('max_price') : null;

            if ($max !== null && $max <= $min) {
                $validator->errors()->add('max_price', 'Batas atas harus lebih besar dari batas bawah (atau kosongkan untuk tanpa batas).');

                return;
            }

            $newMax = $max ?? PHP_INT_MAX;
            foreach (PriceCategoryMap::where('id', '!=', $current->id)->get() as $other) {
                $otherMax = $other->max_price ?? PHP_INT_MAX;
                if ($other->min_price < $newMax && $min < $otherMax) {
                    $validator->errors()->add('min_price', 'Rentang bertumpukan dengan kategori "'.$other->name.'".');

                    return;
                }
            }
        });
    }
}