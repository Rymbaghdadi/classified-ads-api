<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\CategoryField;
use App\Models\CategoryFieldOption;
use App\Services\CategoryApiService;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    protected CategoryApiService $api;

    public function __construct(CategoryApiService $api)
    {
        $this->api = $api;
    }

    public function run(): void
    {
        $categories = $this->api->getCategories();

        foreach ($categories as $node) {
            $this->seedCategoryTree($node, null);
        }

        Category::whereNotNull('parent_external_id')->get()->each(function (Category $category) {
            $parent = Category::where('external_id', $category->parent_external_id)->first();
            if ($parent) {
                $category->update(['parent_id' => $parent->id]);
            }
        });

        Category::all()->each(function (Category $category) {
            $this->seedFieldsForCategory($category);
        });
    }

    protected function seedCategoryTree(array $node, ?string $parentExternalId): void
    {
        $category = Category::updateOrCreate(
            ['external_id' => (string) ($node['externalID'] ?? $node['external_id'])],
            [
                'parent_external_id' => $parentExternalId,
                'name' => $node['name'] ?? '',
                'name_ar' => $node['name_l1'] ?? null,
                'slug' => $node['slug'] ?? null,
                'level' => $node['level'] ?? 0,
                'purpose' => $node['purpose'] ?? null,
                'display_priority' => $node['displayPriority'] ?? null,
                'roles' => $node['roles'] ?? [],
                'location_depth_limits' => $node['locationDepthLimits'] ?? null,
            ]
        );

        foreach ($node['children'] ?? [] as $child) {
            $this->seedCategoryTree($child, $category->external_id);
        }
    }

    protected function seedFieldsForCategory(Category $category): void
    {
        try {
            $data = $this->api->getCategoryFields($category->external_id);
        } catch (\Throwable $e) {
            return; 
        }

        $bucket = $data[$category->external_id] ?? null;
        if (!$bucket || empty($bucket['flatFields'])) {
            return;
        }

        foreach ($bucket['flatFields'] as $fieldData) {
            if (($fieldData['state'] ?? 'active') !== 'active') {
                continue;
            }

            $field = CategoryField::updateOrCreate(
                ['category_id' => $category->id, 'external_id' => $fieldData['id']],
                [
                    'attribute' => $fieldData['attribute'],
                    'name' => $fieldData['name'],
                    'value_type' => $fieldData['valueType'] ?? null,
                    'filter_type' => $fieldData['filterType'] ?? null,
                    'is_required' => (bool) ($fieldData['isMandatory'] ?? false),
                    'group_index' => $fieldData['groupIndex'] ?? null,
                    'display_priority' => $fieldData['displayPriority'] ?? null,
                    'min_value' => $fieldData['minValue'] ?? null,
                    'max_value' => $fieldData['maxValue'] ?? null,
                    'min_length' => $fieldData['minLength'] ?? null,
                    'max_length' => $fieldData['maxLength'] ?? null,
                    'state' => $fieldData['state'] ?? 'active',
                ]
            );

            foreach ($fieldData['choices'] ?? [] as $choice) {
                CategoryFieldOption::updateOrCreate(
                    ['category_field_id' => $field->id, 'value' => (string) $choice['value']],
                    [
                        'external_id' => $choice['id'] ?? null,
                        'label' => $choice['label'] ?? $choice['value'],
                        'slug' => $choice['slug'] ?? null,
                        'display_priority' => $choice['displayPriority'] ?? null,
                    ]
                );
            }
        }
    }
}