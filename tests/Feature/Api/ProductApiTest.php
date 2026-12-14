<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_endpoints_require_authentication(): void
    {
        $this->getJson('/api/v1/products')->assertUnauthorized();
    }

    public function test_employee_can_create_and_list_products(): void
    {
        $user = User::factory()->create([
            'role' => 'empleado',
            'is_active' => true,
        ]);
        Sanctum::actingAs($user);

        $category = Category::create([
            'name' => 'Balones de prueba',
            'description' => 'Categoría para pruebas automatizadas',
            'is_active' => true,
        ]);

        $this->postJson('/api/v1/products', [
            'category_id' => $category->id,
            'name' => 'Balón API de prueba',
            'sku' => 'TEST-API-001',
            'price' => 120000,
            'sale_price' => 110000,
            'stock' => 10,
            'minimum_stock' => 2,
            'is_active' => true,
        ])->assertCreated()
            ->assertJsonPath('data.sku', 'TEST-API-001');

        $this->assertDatabaseHas('products', ['sku' => 'TEST-API-001']);

        $this->getJson('/api/v1/products?search=TEST-API-001')
            ->assertOk()
            ->assertJsonPath('data.0.sku', 'TEST-API-001');
    }

    public function test_client_role_cannot_use_the_management_api(): void
    {
        $user = User::factory()->create([
            'role' => 'cliente',
            'is_active' => true,
        ]);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/products')->assertForbidden();
    }
}
