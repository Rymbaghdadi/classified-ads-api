<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class CategoryApiService
{
    protected string $categoriesUrl = 'https://api-prod.olx-dubizzle.com/api/v1/categories';
    protected string $fieldsUrl = 'https://api-prod.olx-dubizzle.com/api/v1/categoryFields';

    public function getCategories(): array
    {
        return Cache::remember('external.categories', now()->addDay(), function () {
            $response = Http::timeout(30)->get($this->categoriesUrl);
            $response->throw();
            return $response->json();
        });
    }

    public function getCategoryFields(string $categoryExternalId): array
    {
        return Cache::remember("external.category_fields.{$categoryExternalId}", now()->addDay(), function () use ($categoryExternalId) {
            $response = Http::timeout(30)->get($this->fieldsUrl, [
                'categoryExternalIDs' => $categoryExternalId,
                'includeWithoutCategory' => 'true',
                'splitByCategoryIDs' => 'true',
                'flatChoices' => 'true',
                'groupChoicesBySection' => 'true',
                'flat' => 'true',
            ]);
            $response->throw();
            return $response->json();
        });
    }

    public function flushCache(?string $categoryExternalId = null): void
    {
        Cache::forget('external.categories');
        if ($categoryExternalId) {
            Cache::forget("external.category_fields.{$categoryExternalId}");
        }
    }
}