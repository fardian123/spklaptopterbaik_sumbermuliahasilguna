<?php

namespace App\Http\Requests;

use App\Models\Criterion;
use App\Services\Ahp\AhpService;
use App\Services\Ahp\SaatyScale;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AhpCalculationRequest extends FormRequest
{
    private ?Collection $criteriaCache = null;

    public function authorize(): bool
    {
        return true;
    }

    private function criteria(): Collection
    {
        return $this->criteriaCache ??= Criterion::active()->ordered()->get();
    }

    public function rules(): array
    {
        $rules = [];
        $list = $this->criteria()->values();

        foreach ($list as $i => $a) {
            foreach ($list as $j => $b) {
                if ($i < $j) {
                    $rules["cmp.{$a->id}.{$b->id}"] = ['required', Rule::in(SaatyScale::values())];
                }
            }
        }

        return $rules;
    }

    public function attributes(): array
    {
        $attributes = [];
        $list = $this->criteria()->values();

        foreach ($list as $i => $a) {
            foreach ($list as $j => $b) {
                if ($i < $j) {
                    $attributes["cmp.{$a->id}.{$b->id}"] = "perbandingan {$a->code} dengan {$b->code}";
                }
            }
        }

        return $attributes;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $count = $this->criteria()->count();
            if ($count === 0) {
                $v->errors()->add('cmp', 'Belum ada kriteria aktif untuk dihitung.');
            }
            if ($count > AhpService::MAX_CRITERIA) {
                $v->errors()->add('cmp', 'AHP mendukung paling banyak '.AhpService::MAX_CRITERIA.' kriteria aktif.');
            }
        });
    }

    /** @return array<int, array<int, string>> */
    public function comparisons(): array
    {
        return (array) $this->input('cmp', []);
    }
}