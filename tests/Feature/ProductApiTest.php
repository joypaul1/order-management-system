<?php

namespace Tests\Feature;

use App\Modules\Catalog\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    protected function loginUser(string $email, string $password = 'password'): array
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email'    => $email,
            'password' => $password,
        ]);

        $response
            ->assertStatus(200)
            ->assertJsonStructure([
                'access_token',
                'refresh_token',
                'user' => ['id', 'email'],
            ]);

        return [
            'access'  => $response->json('access_token'),
            'refresh' => $response->json('refresh_token'),
        ];
    }

    public function test_admin_can_list_products(): void
    {
        $tokens = $this->loginUser('admin@example.com');

        $response = $this->getJson('/api/v1/products', [
            'Authorization' => 'Bearer ' . $tokens['access'],
        ]);

        $response->assertStatus(200);

        $json = $response->json();

        $this->assertIsArray($json);

        if (isset($json['data'])) {
            $this->assertIsArray($json['data']);
            $this->assertArrayHasKey(0, $json['data']);
        } else {
            if (!empty($json)) {
                $this->assertArrayHasKey(0, $json);
            }
        }
    }

    public function test_public_can_search_products_without_auth(): void
    {
        $response = $this->getJson('/api/v1/products/search?q=mahindra');

        $response->assertStatus(200);
    }

    public function test_admin_can_create_product_with_variants_and_inventory(): void
    {
        $tokens = $this->loginUser('admin@example.com');

        $categoryId = Category::query()->value('id');

        $payload = [
            'category_id' => $categoryId,
            'name'        => 'Test Product From Feature',
            'description' => 'Feature test product',
            'base_price'  => 12345,
            'variants'    => [
                [
                    'color'    => 'Red',
                    'size'     => 'L',
                    'price'    => 13000,
                    'quantity' => 5,
                ],
                [
                    'color'    => null,
                    'size'     => 'XL',
                    'price'    => 13500,
                    'quantity' => 2,
                ],
            ],
        ];

        $response = $this->postJson('/api/v1/products', $payload, [
            'Authorization' => 'Bearer ' . $tokens['access'],
        ]);

        $response->assertSuccessful();

        $response->assertJsonFragment([
            'name' => 'Test Product From Feature',
        ]);

        $productId = $response->json('id') ?? $response->json('data.id') ?? null;

        $this->assertDatabaseHas('products', [
            'name' => 'Test Product From Feature',
        ]);

        $this->assertDatabaseHas('product_variants', [
            'color' => 'Red',
            'size'  => 'L',
        ]);

        $this->assertDatabaseHas('inventories', [
            'quantity' => 5,
        ]);
    }

    public function test_customer_cannot_create_product(): void
    {
        $tokens = $this->loginUser('customer@example.com');

        $payload = [
            'name'       => 'Forbidden Product',
            'base_price' => 1000,
        ];

        $response = $this->postJson('/api/v1/products', $payload, [
            'Authorization' => 'Bearer ' . $tokens['access'],
        ]);

        $response->assertStatus(403);
    }
}
