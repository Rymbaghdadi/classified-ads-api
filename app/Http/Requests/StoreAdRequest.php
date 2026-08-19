<?php

namespace App\Http\Requests;

use App\Models\CategoryField;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAdRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'fields' => ['array'],
        ];

        $categoryId = $this->input('category_id');
        if (!$categoryId) {
            return $rules;
        }

        $fields = CategoryField::with('options')
            ->where('category_id', $categoryId)
            ->where('state', 'active')
            ->get();

        foreach ($fields as $field) {
            $key = "fields.{$field->attribute}";
            $isMulti = $field->filter_type === 'multiple_choice';
            $target = $isMulti ? "{$key}.*" : $key;

            $fieldRules = [$field->is_required ? 'required' : 'nullable'];

            if ($isMulti) {
                $rules[$key] = [$field->is_required ? 'required' : 'nullable', 'array'];
            }

            $typeRules = match ($field->value_type) {
                    'integer' => ['integer'],
                    'float', 'number' => ['numeric'],
                    'enum', 'enum_multiple' => [],
                    default => ['string'],
                };
            $fieldRules = array_merge($fieldRules, $typeRules);

            if ($field->min_value !== null) $fieldRules[] = 'min:' . $field->min_value;
            if ($field->max_value !== null) $fieldRules[] = 'max:' . $field->max_value;
            if ($field->min_length !== null) $fieldRules[] = 'min:' . $field->min_length;
            if ($field->max_length !== null) $fieldRules[] = 'max:' . $field->max_length;

            if ($field->options->isNotEmpty()) {
                $fieldRules[] = Rule::in($field->options->pluck('value')->all());
            }

            $rules[$target] = $fieldRules;
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'fields.*.required' => 'This field is required for the selected category.',
        ];
    }
}