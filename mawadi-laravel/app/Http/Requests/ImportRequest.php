<?php

namespace App\Http\Requests;

use App\Models\Import;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ImportRequest extends FormRequest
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
        return [
            'type' => ['required', Rule::in([Import::TYPE_CONSUMERS, Import::TYPE_TARIFFS, Import::TYPE_READINGS])],
            'tariff_type' => ['nullable', Rule::in(['residential', 'commercial'])],
            'file' => ['required', 'file', 'extensions:csv,txt,xlsx,xls', 'max:10240'],
            'update_existing' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'update_existing' => $this->boolean('update_existing'),
        ]);
    }
}
