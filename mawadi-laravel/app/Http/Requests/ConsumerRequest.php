<?php

namespace App\Http\Requests;

use App\Models\Consumer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConsumerRequest extends FormRequest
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
        $consumer = $this->route('consumer');

        return [
            'account_no' => [
                'required',
                'string',
                'max:50',
                Rule::unique('consumers', 'account_no')->ignore($consumer?->id),
            ],
            'name' => ['required', 'string', 'max:120'],
            'consumer_type' => ['required', Rule::in([
                Consumer::TYPE_RESIDENTIAL,
                Consumer::TYPE_COMMERCIAL,
                Consumer::TYPE_GOVERNMENT,
            ])],
            'location' => ['nullable', 'string', 'max:200'],
            'contacts' => ['nullable', 'string', 'max:30'],
            'reader_id' => ['nullable', 'string', 'max:20'],
            'meter_id' => ['nullable', 'string', 'max:30'],
            'payment_mode' => ['nullable', 'string', 'max:20'],
            'is_registered' => ['boolean'],
            'has_senior_discount' => ['boolean'],
            'has_franchise_discount' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_registered' => $this->boolean('is_registered'),
            'has_senior_discount' => $this->boolean('has_senior_discount'),
            'has_franchise_discount' => $this->boolean('has_franchise_discount'),
            'is_active' => $this->boolean('is_active'),
            'reader_id' => $this->filled('reader_id') ? strtoupper(trim((string) $this->input('reader_id'))) : null,
        ]);
    }
}
