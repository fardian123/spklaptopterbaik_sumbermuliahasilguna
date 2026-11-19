<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CriterionValueMapRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Kriteria bersumber manual tidak memakai pemetaan.
        return $this->user() !== null
            && $this->route('criterion')->source_attribute->mapKind() !== null;
    }

    public function rules(): array
    {
        $criterion = $this->route('criterion');
        $mapId = $this->route('map')?->id;
        $kind = $criterion->source_attribute->mapKind();

        $rules = [
            'score' => ['required', 'numeric', 'min:0', 'max:100000'],
            'note' => ['nullable', 'string', 'max:255'],
        ];

        if ($kind === 'exact') {
            $rules['match_text'] = [
                'required', 'string', 'max:150',
                Rule::unique('criterion_value_maps', 'match_text')->where('criterion_id', $criterion->id)->ignore($mapId),
            ];
        } else {
            $rules['match_number'] = [
                'required', 'numeric', 'min:0', 'max:100000000',
                Rule::unique('criterion_value_maps', 'match_number')->where('criterion_id', $criterion->id)->ignore($mapId),
            ];
        }

        return $rules;
    }

    public function attributes(): array
    {
        return [
            'match_text' => 'teks atribut',
            'match_number' => 'nilai minimum',
            'score' => 'skor',
            'note' => 'catatan',
        ];
    }
}