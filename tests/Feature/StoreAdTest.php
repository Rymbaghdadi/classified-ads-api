<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CategoryField;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreAdTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_post_an_ad_with_dynamic_fields(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['external_id' => '23', 'name' => 'Cars for Sale']);
        $brandField = CategoryField::create([
            'category_id' => $category->id,
            'external_id' => 13366,
            'attribute' => 'brand',
            'name' => 'Brand',
            'value_type' => 'string',
            'filter_type' => 'single_choice',
            'is_required' => true,
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/ads', [
            'category_id' => $category->id,
            'title' => 'Toyota Corolla 2020',
            'description' => 'Well maintained',
            'price' => 15000,
            'fields' => [
                'brand' => 'Toyota',
            ],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.title', 'Toyota Corolla 2020')
            ->assertJsonPath('data.fields.brand', 'Toyota');

        $this->assertDatabaseHas('ads', ['title' => 'Toyota Corolla 2020', 'user_id' => $user->id]);
    }

    public function test_ad_creation_fails_when_required_dynamic_field_missing(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['external_id' => '23', 'name' => 'Cars for Sale']);
        CategoryField::create([
            'category_id' => $category->id,
            'external_id' => 13366,
            'attribute' => 'brand',
            'name' => 'Brand',
            'value_type' => 'string',
            'filter_type' => 'single_choice',
            'is_required' => true,
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/ads', [
            'category_id' => $category->id,
            'title' => 'Toyota Corolla 2020',
            'price' => 15000,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['fields.brand']);
    }

    public function test_guest_cannot_post_an_ad(): void
    {
        $category = Category::create(['external_id' => '23', 'name' => 'Cars for Sale']);

        $response = $this->postJson('/api/v1/ads', [
            'category_id' => $category->id,
            'title' => 'X',
            'price' => 100,
        ]);

        $response->assertStatus(401);
    }
}