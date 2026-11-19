<?php

namespace App\Http\Requests;

use App\Enums\TargetSegment;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi pencarian publik (GET). Harga opsional; keperluan wajib dan harus salah satu dari lima segmen.
 * Kegagalan mengarahkan kembali ke beranda dengan input dipertahankan.
 */
class RecommendationRequest extends FormRequest
{
    public const MAX_PRICE = 1_000_000_000;

    /** Contoh sah: 5000000, 5.000.000, Rp 5.000.000. Tidak sah: 5.00, -5, 5jt, 12,5. */
    private const PRICE_REGEX = '/^(rp\.?\s*)?(\d{1,3}(\.\d{3})+|\d+)$/i';

    public function authorize(): bool
    {
        return true;
    }

    protected function getRedirectUrl(): string
    {
        return route('home').'#cari';
    }

    protected function prepareForValidation(): void
    {
        foreach (['min', 'max', 'keperluan'] as $key) {
            $value = $this->query($key);
            if (is_string($value)) {
                $this->merge([$key => trim($value)]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'min' => ['nullable', 'string', 'max:20', 'regex:'.self::PRICE_REGEX],
            'max' => ['nullable', 'string', 'max:20', 'regex:'.self::PRICE_REGEX],
            'keperluan' => ['required', 'string', Rule::in(TargetSegment::values())],
        ];
    }

    public function messages(): array
    {
        return [
            'min.regex' => 'Harga minimum harus berupa angka Rupiah, misalnya 5.000.000.',
            'max.regex' => 'Harga maksimum harus berupa angka Rupiah, misalnya 12.000.000.',
            'min.max' => 'Harga minimum terlalu panjang.',
            'max.max' => 'Harga maksimum terlalu panjang.',
            'min.string' => 'Harga minimum tidak valid.',
            'max.string' => 'Harga maksimum tidak valid.',
            'keperluan.required' => 'Pilih salah satu keperluan.',
            'keperluan.in' => 'Keperluan yang dipilih tidak dikenal.',
            'keperluan.string' => 'Keperluan yang dipilih tidak valid.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->hasAny(['min', 'max'])) {
                return;
            }

            $min = self::parsePrice($this->input('min'));
            $max = self::parsePrice($this->input('max'));

            if ($min !== null && $min > self::MAX_PRICE) {
                $validator->errors()->add('min', 'Harga minimum tidak boleh lebih dari Rp 1.000.000.000.');
            }
            if ($max !== null && $max > self::MAX_PRICE) {
                $validator->errors()->add('max', 'Harga maksimum tidak boleh lebih dari Rp 1.000.000.000.');
            }
            if ($min !== null && $max !== null && $min > $max && ! $validator->errors()->hasAny(['min', 'max'])) {
                $validator->errors()->add('max', 'Harga maksimum tidak boleh lebih kecil dari harga minimum.');
            }
        });
    }

    public static function parsePrice(mixed $text): ?int
    {
        if (! is_string($text) || $text === '') {
            return null;
        }

        $digits = preg_replace('/\D/', '', $text);
        if ($digits === '') {
            return null;
        }

        // Cegah overflow integer: nilai raksasa ditandai melewati batas agar ditolak validator.
        return strlen($digits) > 12 ? self::MAX_PRICE + 1 : (int) $digits;
    }

    public function minPrice(): ?int
    {
        return self::parsePrice($this->input('min'));
    }

    public function maxPrice(): ?int
    {
        return self::parsePrice($this->input('max'));
    }

        public function targetSegment(): TargetSegment
    {
        return TargetSegment::from($this->input('keperluan'));
    }
}