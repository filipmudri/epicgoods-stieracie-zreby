<?php

namespace App\Http\Requests;

use App\Enums\PrizeType;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateScratchPrizesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // demo – v e-shope by tu bola kontrola admin oprávnení
    }

    public function rules(): array
    {
        $min = config('scratch.discount_min', 1);
        $max = config('scratch.discount_max', 7);

        return [
            'prizes' => ['required', 'array', 'min:1', 'max:'.config('scratch.max_prizes', 12)],
            'prizes.*.emoji' => ['required', 'string', 'max:32', 'distinct', $this->singleEmoji()],
            'prizes.*.name' => ['required', 'string', 'max:60'],
            'prizes.*.type' => ['required', Rule::enum(PrizeType::class)],
            'prizes.*.value' => [
                'nullable',
                'required_if:prizes.*.type,'.PrizeType::Discount->value,
                'numeric',
                "between:{$min},{$max}",
                'decimal:0,2',
            ],
            'prizes.*.probability' => ['required', 'numeric', 'between:0,100', 'decimal:0,2'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $sum = round(collect($this->input('prizes'))->sum(fn ($p) => (float) $p['probability']), 2);

                if (abs($sum - 100) > 0.001) {
                    $validator->errors()->add(
                        'prizes',
                        sprintf('Súčet pravdepodobností musí byť presne 100 %% (aktuálne %s %%).', $this->formatNumber($sum)),
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        $min = config('scratch.discount_min', 1);
        $max = config('scratch.discount_max', 7);

        return [
            'prizes.required' => 'Pridaj aspoň jednu výhru.',
            'prizes.min' => 'Pridaj aspoň jednu výhru.',
            'prizes.max' => 'Žreb môže mať najviac :max výhier.',
            'prizes.*.emoji.required' => 'Vyber emoji.',
            'prizes.*.emoji.distinct' => 'Každá výhra musí mať iné emoji.',
            'prizes.*.name.required' => 'Zadaj názov výhry.',
            'prizes.*.name.max' => 'Názov môže mať najviac :max znakov.',
            'prizes.*.type.required' => 'Vyber typ výhry.',
            'prizes.*.type.enum' => 'Neplatný typ výhry.',
            'prizes.*.value.required_if' => 'Zadaj hodnotu zľavy.',
            'prizes.*.value.numeric' => 'Hodnota musí byť číslo.',
            'prizes.*.value.between' => "Zľava musí byť od {$min} do {$max} €.",
            'prizes.*.value.decimal' => 'Najviac 2 desatinné miesta.',
            'prizes.*.probability.required' => 'Zadaj šancu.',
            'prizes.*.probability.numeric' => 'Šanca musí byť číslo.',
            'prizes.*.probability.between' => 'Šanca musí byť 0 – 100 %.',
            'prizes.*.probability.decimal' => 'Najviac 2 desatinné miesta.',
        ];
    }

    /** Emoji musí byť jeden grafém (napr. 🍋, 👍🏽, 🏳️‍🌈) a nie písmeno/číslo. */
    private function singleEmoji(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            $value = trim((string) $value);

            // grapheme_strlen (ext-intl) počíta zložené emoji správne; \X v starších PCRE nie vždy.
            $graphemes = function_exists('grapheme_strlen')
                ? grapheme_strlen($value)
                : (preg_match('/^\X$/u', $value) === 1 ? 1 : 2);

            if ($graphemes !== 1 || preg_match('/^[\p{L}\p{N}\p{P}\s]/u', $value) === 1) {
                $fail('Zadaj práve jedno emoji.');
            }
        };
    }

    private function formatNumber(float $number): string
    {
        return rtrim(rtrim(number_format($number, 2, ',', ' '), '0'), ',');
    }
}
