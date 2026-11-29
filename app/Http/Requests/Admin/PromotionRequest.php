<?php

namespace App\Http\Requests\Admin;

use App\Enums\DiscountType;
use App\Models\Promotion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PromotionRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request. A percentage cannot
     * exceed 100 and a fixed amount is given in whole pesos.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Promotion|null $promotion */
        $promotion = $this->route('promotion');

        $isPercentage = $this->input('discount_type') === DiscountType::Percentage->value;

        return [
            'name' => ['required', 'string', 'max:50', Rule::unique(Promotion::class)->ignore($promotion?->id)],
            'discount_type' => ['required', Rule::enum(DiscountType::class)],
            'discount_value' => ['required', 'numeric', 'gt:0', ...($isPercentage ? ['max:100'] : ['integer', 'max:10000000'])],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * Get the custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.unique' => __('Ya existe una promoción con ese nombre. Si fue eliminada, reactívala desde la lista de eliminadas.'),
            'ends_on.after_or_equal' => __('La fecha de término no puede ser anterior a la de inicio.'),
        ];
    }
}
