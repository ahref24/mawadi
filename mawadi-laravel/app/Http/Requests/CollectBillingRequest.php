<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CollectBillingRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'billing_ids' => ['required', 'array', 'min:1'],
            'billing_ids.*' => ['integer', 'min:1'],
            'tendered' => ['required', 'numeric', 'min:0'],
            'penalty_override' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
