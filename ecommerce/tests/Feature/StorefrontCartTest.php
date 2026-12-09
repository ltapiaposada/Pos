<?php

namespace Tests\Feature;

use App\Models\AdministrativeTenant;
use App\Models\Storefront;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StorefrontCartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createAdministrativeSchema();
    }

    public function test_a_storefront_keeps_its_cart_isolated_and_shows_the_legacy_purchase_flow(): void
    {
        $tenant = AdministrativeTenant::create([
            'tenant_uuid' => '018f0a50-7ec4-7e72-b7d1-0c4f2a8f4f1d',
            'name' => 'Tienda de prueba',
            'status' => 'active',
        ]);
        $this->grantStorefrontAccess($tenant);
        $tenant->update(['domain' => 'localhost']);
        Storefront::create(['company_id' => $tenant->id, 'domain' => 'localhost']);
        $price = 12000;
        $stock = 8;
        $customer = [
            'external_customer_uuid' => '7c2a18cd-1e86-4388-b4bc-42a42d0db35a',
            'name' => 'Cliente de prueba',
            'email' => 'qa@example.test',
            'phone' => null,
            'address' => 'Dirección de prueba',
        ];
        Http::fake([
            '*/catalog' => function () use (&$price) {
                return Http::response(['flat_shipping' => 500, 'products' => [[
                    'id' => 87,
                    'name' => 'Café de prueba',
                    'sku' => 'CAFE-01',
                    'description' => null,
                    'image_url' => null,
                    'price' => $price,
                    'currency' => 'COP',
                    'tax_rate' => 19,
                    'product_type' => 'simple',
                    'category' => 'Bebidas',
                    'variants' => [],
                ]]]);
            },
            '*/availability' => function () use (&$stock) {
                return Http::response(['availability' => [['product_id' => 87, 'stock' => $stock]]]);
            },
            '*/contacts/'.$customer['external_customer_uuid'] => Http::response(['customer' => $customer]),
            '*/api/v1/orders' => Http::response(['message' => 'El precio cambió. Revisa el total actualizado.'], 422),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Café de prueba')
            ->assertSee('Productos destacados');

        $this->post('/carrito', ['product_id' => 87, 'quantity' => 2])
            ->assertRedirect();

        $this->get('/carrito')
            ->assertOk()
            ->assertSee('Productos seleccionados')
            ->assertSee('Envío')
            ->assertSee('29,060.00');

        $this->get('/checkout')
            ->assertRedirect('/ingresar');

        $price = 14000;
        $this->withSession(['ecommerce.contact.'.$tenant->id => $customer])->get('/checkout')
            ->assertOk()
            ->assertSee('33,820.00')
            ->assertDontSee('value="card"', false)
            ->assertSee('name="expected_total_before_coupon" value="33820.00"', false);

        $this->from('/checkout')->post('/checkout', [
            'address' => $customer['address'],
            'payment_method' => 'card',
            'expected_total_before_coupon' => '33820.00',
            'expected_currency' => 'COP',
        ])->assertRedirect('/checkout')->assertSessionHasErrors('payment_method');
        Http::assertNotSent(fn ($request) => str_ends_with($request->url(), '/api/v1/orders'));

        $this->from('/checkout')->post('/checkout', [
            'address' => $customer['address'],
            'payment_method' => 'contraentrega',
            'expected_total_before_coupon' => '33820.00',
            'expected_currency' => 'COP',
        ])->assertRedirect('/checkout')->assertSessionHasErrors('checkout');
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/api/v1/orders')
            && (float) $request['expected_total_before_coupon'] === 33820.0
            && $request['expected_currency'] === 'COP');
        $this->get('/carrito')->assertSee('Café de prueba');

        $stock = 0;
        $this->get('/')->assertOk()->assertSee('Agotado')->assertSee('0 disponibles')
            ->assertSee('data-available="0"', false);
    }
}
