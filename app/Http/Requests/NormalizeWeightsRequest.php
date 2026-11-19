<?php

namespace App\Http\Requests;

use Illuminate\Validation\Validator;

/** Normalisasi hanya menyesuaikan proporsi; angka boleh di luar 0-1 asalkan tidak negatif dan total > 0. */
class NormalizeWeightsRequest extends ManualWeightRequest
{
    protected function weightRules(): array
    {
        return ['required', 'numeric', 'min:0'];
    }

    protected function checkTotal(Validator $validator): void
    {
        if (array_sum($this->weightsById()) <= 0) {
            $validator->errors()->add('weights', 'Isi bobot terlebih dahulu: total harus lebih dari 0 agar bisa dinormalisasi.');
        }
    }
}