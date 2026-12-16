<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CaptureReadingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'new_reading' => ['required', 'numeric', 'min:0', 'max:999999'],
            'reading_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:reading_date'],
            'manual_rate' => ['nullable', 'numeric', 'min:0', 'max:999999'],
        ];
    }
}
