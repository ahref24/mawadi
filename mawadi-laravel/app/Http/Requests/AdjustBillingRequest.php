<?php

namespace App\Http\Requests;

use App\Services\AdjustmentService;
use Illuminate\Foundation\Http\FormRequest;

class AdjustBillingRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $numeric = ['nullable', 'numeric', 'min:0'];

        return [
            'prev_reading' => $numeric,
            'new_reading' => $numeric,
            'consume' => $numeric,
            'rate' => $numeric,
            'sc_discount' => $numeric,
            'ft_discount' => $numeric,
            'arrears' => $numeric,
            'installment_balance' => $numeric,
            'extra_materials' => $numeric,
            'penalty' => $numeric,
            'due_date' => ['nullable', 'date'],
            'reason' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * Adjustable billing values only, omitting null numeric inputs so an
     * empty field leaves the stored value unchanged.
     *
     * @return array<string, mixed>
     */
    public function adjustmentValues(): array
    {
        $values = [];

        foreach (AdjustmentService::ADJUSTABLE_FIELDS as $field) {
            if ($this->has($field) && $this->{$field} !== null && $this->{$field} !== '') {
                $values[$field] = $this->{$field};
            }
        }

        return $values;
    }
}
