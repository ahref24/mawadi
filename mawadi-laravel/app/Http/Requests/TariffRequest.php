<?php

namespace App\Http\Requests;

use App\Models\Tariff;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TariffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $tariff = $this->route('tariff');
        $type = $this->input('type');

        return [
            'type' => ['required', Rule::in([Tariff::TYPE_RESIDENTIAL, Tariff::TYPE_COMMERCIAL])],
            'consume' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('tariffs', 'consume')
                    ->where(fn ($query) => $query->where('type', $type))
                    ->ignore($tariff?->id),
            ],
            'rate' => ['required', 'numeric', 'min:0'],
            'bracket' => ['nullable', 'integer', 'min:0'],
            'is_shown' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_shown' => $this->boolean('is_shown'),
        ]);
    }
}
