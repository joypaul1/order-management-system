<?php

namespace Tests\Feature;

use App\Modules\Catalog\Models\Inventory;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Sales\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderApiTest extends TestCase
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

    public function test_customer_can_create_order_and_reserve_stock(): void
    {
        $tokens = $this->loginUser('customer@example.com');

        /** @var ProductVariant $variant */
        $variant = ProductVariant::with('inventory')->firstOrFail();
        $inventoryBefore = $variant->inventory;

        $payload = [
            'items' => [
                [
                    'product_id'         => $variant->product_id,
                    'product_variant_id' => $variant->id,
                    'quantity'           => 1,
                ],
            ],
        ];

        $response = $this->postJson('/api/v1/orders', $payload, [
            'Authorization' => 'Bearer ' . $tokens['access'],
        ]);

        $response
            ->assertStatus(201)
            ->assertJsonFragment([
                'status' => 'pending',
            ]);

        $orderId = $response->json('id');
        $this->assertDatabaseHas('orders', ['id' => $orderId]);

        $inventoryAfter = Inventory::where('product_variant_id', $variant->id)->first();

        // pending: quantity same, reserved_quantity += 1
        $this->assertEquals(
            $inventoryBefore->quantity,
            $inventoryAfter->quantity,
            'Quantity should not change on pending'
        );

        $this->assertEquals(
            $inventoryBefore->reserved_quantity + 1,
            $inventoryAfter->reserved_quantity,
            'Reserved quantity should increase by ordered qty'
        );
    }

    public function test_admin_can_update_order_status_and_deduct_stock(): void
    {
        // 1) create order as customer
        $customerTokens = $this->loginUser('customer@example.com');
        $variant        = ProductVariant::with('inventory')->firstOrFail();
        $inventoryBefore = $variant->inventory->replicate();

        $createResponse = $this->postJson('/api/v1/orders', [
            'items' => [
                [
                    'product_id'         => $variant->product_id,
                    'product_variant_id' => $variant->id,
                    'quantity'           => 2,
                ],
            ],
        ], [
            'Authorization' => 'Bearer ' . $customerTokens['access'],
        ]);

        $createResponse->assertStatus(201);
        $orderId = $createResponse->json('id');

        // 2) admin moves order to processing → should deduct stock & clear reserved
        $adminTokens = $this->loginUser('admin@example.com');

        $statusResponse = $this->postJson("/api/v1/orders/{$orderId}/status", [
            'status' => 'processing',
        ], [
            'Authorization' => 'Bearer ' . $adminTokens['access'],
        ]);

        $statusResponse
            ->assertStatus(200)
            ->assertJsonFragment([
                'status' => 'processing',
            ]);

        $inventoryAfter = Inventory::where('product_variant_id', $variant->id)->first();

        // quantity should decrease by 2
        $this->assertEquals(
            $inventoryBefore->quantity - 2,
            $inventoryAfter->quantity,
            'Quantity should decrease by ordered amount'
        );

        $this->assertEquals(
            $inventoryBefore->reserved_quantity,
            $inventoryAfter->reserved_quantity,
            'Reserved quantity should match initial after processing'
        );
    }

    public function test_customer_can_only_see_own_orders(): void
    {
        $customerTokens = $this->loginUser('customer@example.com');
        $variant        = ProductVariant::firstOrFail();

        $this->postJson('/api/v1/orders', [
            'items' => [
                [
                    'product_id'         => $variant->product_id,
                    'product_variant_id' => $variant->id,
                    'quantity'           => 1,
                ],
            ],
        ], [
            'Authorization' => 'Bearer ' . $customerTokens['access'],
        ])->assertStatus(201);

        // register another customer
        $this->postJson('/api/v1/auth/register', [
            'name'                  => 'Another Customer',
            'email'                 => 'another@example.com',
            'password'              => 'password',
            'password_confirmation' => 'password',
        ])->assertStatus(201);

        $secondTokens = $this->loginUser('another@example.com');

        $response = $this->getJson('/api/v1/orders', [
            'Authorization' => 'Bearer ' . $secondTokens['access'],
        ]);

        $response->assertStatus(200);

        $json = $response->json();

        if (isset($json['data']) && is_array($json['data'])) {
            $this->assertCount(0, $json['data']);
        } else {
            $this->assertTrue(
                empty($json),
                'Second customer should not see first customer orders'
            );
        }
    }

    public function test_admin_can_list_all_orders(): void
    {
        $adminTokens = $this->loginUser('admin@example.com');

        $response = $this->getJson('/api/v1/orders', [
            'Authorization' => 'Bearer ' . $adminTokens['access'],
        ]);

        $response->assertStatus(200);

        $json = $response->json();
        $this->assertIsArray($json);
    }
}
