<?php

namespace Tests;

use App\Models\Material;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function makeOwner(array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => 'Nadia Rahmawati',
            'email' => 'owner@raaflorist.id',
            'password' => 'password',
            'role' => 'owner',
        ], $attributes));
    }

    protected function makeFlorist(array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => 'Dimas Pratama',
            'email' => 'florist@raaflorist.id',
            'password' => 'password',
            'role' => 'florist',
        ], $attributes));
    }

    protected function makeMaterial(array $attributes = []): Material
    {
        return Material::create(array_merge([
            'name' => 'Mawar Putih Avalanche',
            'category' => 'flower',
            'unit' => 'tangkai',
            'stock' => 100,
            'min_stock' => 10,
            'cost_price' => 7000,
        ], $attributes));
    }

    protected function makeProduct(array $attributes = []): Product
    {
        return Product::create(array_merge([
            'code' => 'BQT-ELY-04',
            'name' => 'Elysian Pastel Hydrangea & Rose',
            'selling_price' => 650000,
            'is_ready_stock' => true,
        ], $attributes));
    }

    /**
     * Payload pembuatan pesanan multi-bahan (FR-04).
     */
    protected function orderPayload(array $overrides = []): array
    {
        return array_merge([
            'customer_name' => 'Adinda Saraswati',
            'customer_phone' => '0812-8899-2311',
            'delivery_date' => now()->addDay()->format('Y-m-d\TH:i'),
            'greeting_card_text' => 'Happy Birthday my dearest Sarah!',
            'details' => [
                [
                    'product_id' => null,
                    'quantity_product' => 1,
                    'unit_price' => 650000,
                    'material_id' => 0,
                    'material_quantity_used' => 5,
                    'is_main' => 1,
                    'custom_notes' => '',
                ],
            ],
            'action' => 'draft',
        ], $overrides);
    }

    protected function createOrderWithDetails(array $payload, User $creator, array $materials): Order
    {
        $details = $payload['details'];
        foreach ($details as $i => $detail) {
            $details[$i]['material_id'] = $materials[$i]->id;
        }
        $payload['details'] = $details;

        $response = $this->actingAs($creator)->post('/orders', $payload);
        $response->assertRedirect();

        return Order::latest('id')->firstOrFail();
    }

    protected function rupiah($amount): string
    {
        return 'Rp '.number_format((float) $amount, 0, ',', '.');
    }

    protected function withTwoMaterials(): array
    {
        return [
            $this->makeMaterial(['name' => 'Hydrangea Biru Premium', 'stock' => 50, 'cost_price' => 32000]),
            $this->makeMaterial(['name' => 'Wrapping Korea Matte Sage', 'category' => 'wrapping', 'unit' => 'lembar', 'stock' => 40, 'cost_price' => 4200]),
        ];
    }
}
