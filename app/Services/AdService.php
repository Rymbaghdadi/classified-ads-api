<?php

namespace App\Services;

use App\Models\Ad;
use App\Models\CategoryField;
use Illuminate\Support\Facades\DB;

class AdService
{
    public function createAd(array $validated, int $userId): Ad
    {
        return DB::transaction(function () use ($validated, $userId) {
            $ad = Ad::create([
                'user_id' => $userId,
                'category_id' => $validated['category_id'],
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'price' => $validated['price'],
            ]);

            $fieldsInput = $validated['fields'] ?? [];
            if (!empty($fieldsInput)) {
                $categoryFields = CategoryField::where('category_id', $validated['category_id'])
                    ->get()
                    ->keyBy('attribute');

                foreach ($fieldsInput as $attribute => $value) {
                    $field = $categoryFields->get($attribute);
                    if (!$field) {
                        continue;
                    }

                    $values = is_array($value) ? $value : [$value];
                    foreach ($values as $singleValue) {
                        $ad->fieldValues()->create([
                            'category_field_id' => $field->id,
                            'value' => $singleValue,
                        ]);
                    }
                }
            }

            return $ad->load('fieldValues.categoryField');
        });
    }
}