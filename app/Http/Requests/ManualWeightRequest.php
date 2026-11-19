<?php

namespace App\Http\Requests;

use App\Models\Criterion;
use App\Services\Weights\WeightService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ManualWeightRequest extends FormRequest
{
    private ?array $criteriaCache = null;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<int, string> [id => kode] */
    protected function criteria(): array
    {
        return $this->criteriaCache ??= Criterion::active()->ordered()->pluck('code', 'id')->all();
    }

    protected function prepareForValidation(): void
    {
        $weights = array_map(
            fn ($v) => is_string($v) ? str_replace(',', '.', trim($v)) : $v,
            (array) $this->input('weights', [])
        );
        $this->merge(['weights' => $weights]);
    }

    protected function weightRules(): array
    {
        return ['required', 'numeric', 'min:0', 'max:1'];
    }

    public function rules(): array
    {
        $rules = ['note' => ['nullable', 'string', 'max:255']];
        foreach (array_keys($this->criteria()) as $id) {
            $rules["weights.{$id}"] = $this->weightRules();
        }

        return $rules;
    }

    public function attributes(): array
    {
        $attributes = ['note' => 'catatan'];
        foreach ($this->criteria() as $id => $code) {
            $attributes["weights.{$id}"] = "bobot {$code}";
        }

        return $attributes;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->isEmpty()) {
                $this->checkTotal($v);
            }
        });
    }

    protected function checkTotal(Validator $validator): void
    {
        $weights = $this->weightsById();
        if ($weights === []) {
            $validator->errors()->add('weights', 'Belum ada kriteria aktif.');

            return;
        }

        $sum = array_sum($weights);
        if (abs($sum - 1) > WeightService::TOLERANCE) {
            $validator->errors()->add('weights', 'Total bobot harus 1, saat ini '.WeightService::format($sum).'. Gunakan tombol Normalisasi untuk menyesuaikan proporsi.');
        }
    }

    /** @return array<int, float> */
    public function weightsById(): array
    {
        $input = (array) $this->input('weights', []);
        $result = [];
        foreach (array_keys($this->criteria()) as $id) {
            $result[$id] = (float) ($input[$id] ?? 0);
        }

        return $result;
    }
}