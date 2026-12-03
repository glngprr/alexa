<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\Shipment;
use App\Models\User;
use App\Services\BiteshipService;
use Database\Seeders\CatalogSeeder;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ShipmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
    }

    private function createPaidOrder(User $user, array $overrides = []): Order
    {
        $address = Address::create([
            'user_id' => $user->id,
            'recipient_name' => 'Jane Doe',
            'phone' => '081234567890',
            'address' => 'Jl. Senopati No. 88, Kebayoran Baru',
            'city' => 'Jakarta Selatan',
            'province' => 'DKI Jakarta',
            'postal_code' => '12190',
        ]);

        $variant = ProductVariant::first();

        $subtotal = $variant->price * 2;
        $shippingCost = 0;
        $total = $subtotal + $shippingCost;

        $orderData = array_merge([
            'user_id' => $user->id,
            'order_number' => 'ALX-TEST-' . strtoupper(uniqid()),
            'shipping_address_id' => $address->id,
            'subtotal' => $subtotal,
            'shipping_cost' => $shippingCost,
            'total' => $total,
            'order_status' => 'processing',
        ], $overrides);

        $order = Order::create($orderData);

        OrderItem::create([
            'order_id' => $order->id,
            'product_variant_id' => $variant->id,
            'product_name' => $variant->product->name,
            'variant_name' => $variant->name,
            'sku' => $variant->sku,
            'unit_price' => $variant->price,
            'quantity' => 2,
            'subtotal' => $subtotal,
        ]);

        Payment::create([
            'order_id' => $order->id,
            'payment_gateway' => 'midtrans',
            'amount' => $total,
            'status' => 'paid',
            'transaction_id' => 'midtrans-test-' . uniqid(),
            'paid_at' => now(),
        ]);

        return $order;
    }

    /**
     * 1. Unauthorized guest or non-admin customer cannot create a shipment.
     */
    public function test_non_admin_cannot_create_shipment(): void
    {
        $customer = User::factory()->create(['is_admin' => false]);
        $order = $this->createPaidOrder($customer);

        // Guest redirect to login
        $guestResponse = $this->post(route('admin.orders.shipment.store', $order->order_number));
        $guestResponse->assertRedirect(route('login'));

        // Customer forbidden (403)
        $customerResponse = $this->actingAs($customer)->post(route('admin.orders.shipment.store', $order->order_number));
        $customerResponse->assertStatus(403);

        $this->assertDatabaseMissing('shipments', ['order_id' => $order->id]);
    }

    private function configureValidBiteship(): void
    {
        Config::set('services.biteship.api_key', 'biteship_test.admin_secret_key');
        Config::set('services.biteship.base_url', 'https://api.biteship.com');
        Config::set('services.biteship.origin', [
            'contact_name' => 'Alexa Warehouse',
            'contact_phone' => '081234567890',
            'address' => 'Jl. Sudirman Kav. 52-53, SCBD',
            'postal_code' => '12190',
        ]);
    }

    /**
     * 2. Cannot create shipment if order is unpaid.
     */
    public function test_cannot_create_shipment_for_unpaid_order(): void
    {
        $this->configureValidBiteship();
        $admin = User::factory()->create(['is_admin' => true]);
        $customer = User::factory()->create();
        $order = $this->createPaidOrder($customer);
        // Set payment status to pending
        $order->payment->update(['status' => 'pending']);

        Http::fake();

        $response = $this->actingAs($admin)->post(route('admin.orders.shipment.store', $order->order_number), [
            'courier_option' => 'jne|reg',
        ]);

        $response->assertRedirect(route('admin.orders.show', $order->order_number));
        $response->assertSessionHas('error');

        Http::assertNothingSent();
        $this->assertDatabaseMissing('shipments', ['order_id' => $order->id]);
    }

    /**
     * 3. Admin can create shipment for paid order via Biteship Order API.
     */
    public function test_admin_can_create_shipment_for_paid_order(): void
    {
        $this->configureValidBiteship();
        $admin = User::factory()->create(['is_admin' => true]);
        $customer = User::factory()->create();
        $order = $this->createPaidOrder($customer);

        Http::fake([
            'https://api.biteship.com/v1/orders' => Http::response([
                'success' => true,
                'id' => 'bsh-order-admin-1',
                'status' => 'confirmed',
                'courier' => [
                    'company' => 'jne',
                    'type' => 'reg',
                    'name' => 'JNE Reguler',
                    'tracking_id' => 'bsh-track-admin-1',
                    'waybill_id' => 'AWB_JNE_11223344',
                    'link' => 'https://biteship.com/track/bsh-track-admin-1',
                    'history' => [],
                ],
            ], 201),
        ]);

        $response = $this->actingAs($admin)->post(route('admin.orders.shipment.store', $order->order_number), [
            'courier_option' => 'jne|reg',
        ]);

        $response->assertRedirect(route('admin.orders.show', $order->order_number));
        $response->assertSessionHas('success');

        Http::assertSent(function ($request) use ($order) {
            $data = $request->data();
            $item = $order->orderItems->first();

            return $request->url() === 'https://api.biteship.com/v1/orders'
                && $data['origin_contact_name'] === 'Alexa Warehouse'
                && $data['origin_postal_code'] === 12190
                && $data['destination_contact_name'] === 'Jane Doe'
                && $data['destination_postal_code'] === 12190
                && $data['courier_company'] === 'jne'
                && $data['courier_type'] === 'reg'
                && $data['delivery_type'] === 'now'
                && $data['reference_id'] === $order->order_number
                && count($data['items']) === 1
                && $data['items'][0]['value'] === $item->unit_price
                && $data['items'][0]['quantity'] === 2
                && $data['items'][0]['weight'] === $item->productVariant->product->weight_grams;
        });

        $this->assertDatabaseHas('shipments', [
            'order_id' => $order->id,
            'provider' => 'biteship',
            'biteship_order_id' => 'bsh-order-admin-1',
            'biteship_tracking_id' => 'bsh-track-admin-1',
            'waybill_id' => 'AWB_JNE_11223344',
            'courier_code' => 'jne',
            'courier_service' => 'reg',
            'courier_name' => 'JNE Reguler',
            'status' => 'pending',
        ]);

        // Status 'confirmed' maps to 'pending', so order_status must NOT prematurely become shipped/delivered
        $order->refresh();
        $this->assertEquals('processing', $order->order_status);
        $this->assertEquals('paid', $order->paymentStatus());
    }

    /**
     * 4. Duplicate shipment creation is prevented.
     */
    public function test_duplicate_shipment_creation_is_prevented(): void
    {
        $this->configureValidBiteship();
        $admin = User::factory()->create(['is_admin' => true]);
        $customer = User::factory()->create();
        $order = $this->createPaidOrder($customer);

        Shipment::create([
            'order_id' => $order->id,
            'provider' => 'biteship',
            'biteship_order_id' => 'bsh-existing-111',
            'waybill_id' => 'AWB_EXISTING_111',
            'courier_code' => 'jne',
            'courier_service' => 'reg',
            'status' => 'pending',
        ]);

        Http::fake();

        $response = $this->actingAs($admin)->post(route('admin.orders.shipment.store', $order->order_number), [
            'courier_option' => 'jne|reg',
        ]);

        $response->assertRedirect(route('admin.orders.show', $order->order_number));
        $response->assertSessionHas('error');

        Http::assertNothingSent();
        $this->assertEquals(1, $order->shipments()->count());
    }

    /**
     * 5. Customer can view their own shipment tracking, other customer cannot.
     */
    public function test_customer_can_view_own_shipment_details(): void
    {
        $customer1 = User::factory()->create();
        $customer2 = User::factory()->create();

        $order = $this->createPaidOrder($customer1);

        Shipment::create([
            'order_id' => $order->id,
            'provider' => 'manual',
            'waybill_id' => 'AWB-TEST-889900',
            'courier_code' => 'jne',
            'courier_service' => 'reg',
            'courier_name' => 'JNE Regular',
            'status' => 'in_transit',
            'history' => [
                [
                    'note' => 'Package picked up by courier',
                    'updated_at' => '2026-10-04 09:00:00',
                ],
            ],
        ]);

        // Owner can view
        $response = $this->actingAs($customer1)->get(route('orders.show', $order->order_number));
        $response->assertStatus(200);
        $response->assertSee('Shipping &amp; Tracking', false);
        $response->assertSee('AWB-TEST-889900');
        $response->assertSee('JNE Regular');
        $response->assertSee('Package picked up by courier');

        // Other customer cannot view
        $response2 = $this->actingAs($customer2)->get(route('orders.show', $order->order_number));
        $response2->assertStatus(403);
    }

    /**
     * 6. Tracking refresh informs customer of up to date status.
     */
    public function test_customer_can_refresh_tracking(): void
    {
        $customer = User::factory()->create();
        $order = $this->createPaidOrder($customer);

        Shipment::create([
            'order_id' => $order->id,
            'provider' => 'manual',
            'waybill_id' => 'AWB-LIVE-123',
            'status' => 'shipped',
        ]);

        $response = $this->actingAs($customer)->post(route('orders.shipment.track', $order->order_number));

        $response->assertRedirect(route('orders.show', $order->order_number));
        $response->assertSessionHas('info');
    }

    /**
     * 7. Tracking refresh without shipment returns error.
     */
    public function test_refresh_tracking_without_shipment_returns_error(): void
    {
        $customer = User::factory()->create();
        $order = $this->createPaidOrder($customer);

        $response = $this->actingAs($customer)->post(route('orders.shipment.track', $order->order_number));

        $response->assertRedirect(route('orders.show', $order->order_number));
        $response->assertSessionHas('error');
    }

    /**
     * 8. Biteship configuration detection validates API key and base URL.
     */
    public function test_biteship_configuration_detection(): void
    {
        Config::set('services.biteship.api_key', '');
        Config::set('services.biteship.base_url', 'https://api.biteship.com');
        $this->assertFalse((new BiteshipService())->isConfigured());

        Config::set('services.biteship.api_key', 'biteship_test.valid_key_123');
        Config::set('services.biteship.base_url', 'https://api-sandbox.biteship.com');
        $this->assertFalse((new BiteshipService())->isConfigured());

        Config::set('services.biteship.base_url', 'not-a-valid-url');
        $this->assertFalse((new BiteshipService())->isConfigured());

        Config::set('services.biteship.base_url', 'https://api.biteship.com');
        $service = new BiteshipService();
        $this->assertTrue($service->isConfigured());
        $this->assertTrue($service->isSandbox());
    }

    /**
     * 9. BiteshipService creates an order via POST /v1/orders with Bearer auth.
     */
    public function test_biteship_create_order_success(): void
    {
        Config::set('services.biteship.api_key', 'biteship_test.secret_sandbox_key');
        Config::set('services.biteship.base_url', 'https://api.biteship.com');

        Http::fake([
            'https://api.biteship.com/v1/orders' => Http::response([
                'success' => true,
                'id' => 'bsh-order-001',
                'status' => 'confirmed',
                'courier' => [
                    'company' => 'jne',
                    'type' => 'reg',
                    'name' => 'JNE Regular',
                    'tracking_id' => 'bsh-track-001',
                    'waybill_id' => 'AWB-998877',
                    'link' => 'https://biteship.com/track/bsh-track-001',
                    'history' => [],
                ],
            ], 201),
        ]);

        $service = new BiteshipService();
        $result = $service->createOrder([
            'origin_contact_name' => 'Alexa Fulfillment',
            'origin_contact_phone' => '081234567890',
            'origin_address' => 'Jl. Sudirman Kav. 52-53',
            'origin_postal_code' => 12190,
            'destination_contact_name' => 'Jane Doe',
            'destination_contact_phone' => '081299887766',
            'destination_address' => 'Jl. Senopati No. 88',
            'destination_postal_code' => 12190,
            'courier_company' => 'jne',
            'courier_type' => 'reg',
            'delivery_type' => 'now',
            'items' => [
                [
                    'name' => 'Alexa Forma - Ivory',
                    'value' => 899000,
                    'quantity' => 1,
                    'weight' => 280,
                ],
            ],
        ]);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.biteship.com/v1/orders'
                && $request->method() === 'POST'
                && $request->hasHeader('Authorization', 'Bearer biteship_test.secret_sandbox_key');
        });

        $this->assertEquals('bsh-order-001', $result['biteship_order_id']);
        $this->assertEquals('bsh-track-001', $result['biteship_tracking_id']);
        $this->assertEquals('AWB-998877', $result['waybill_id']);
        $this->assertEquals('jne', $result['courier_code']);
        $this->assertEquals('reg', $result['courier_service']);
        $this->assertEquals('JNE Regular', $result['courier_name']);
        $this->assertEquals('pending', $result['status']);
    }

    /**
     * 10. BiteshipService handles Order API error responses without exposing API key.
     */
    public function test_biteship_create_order_error_does_not_expose_api_key(): void
    {
        $secretKey = 'biteship_test.super_secret_token_999';
        Config::set('services.biteship.api_key', $secretKey);
        Config::set('services.biteship.base_url', 'https://api.biteship.com');

        Http::fake([
            'https://api.biteship.com/v1/orders' => Http::response([
                'success' => false,
                'error' => "Invalid postal code for token {$secretKey}",
            ], 400),
        ]);

        $service = new BiteshipService();

        try {
            $service->createOrder(['courier_company' => 'jne']);
            $this->fail('Expected Exception was not thrown.');
        } catch (Exception $e) {
            $this->assertStringContainsString('Biteship API error:', $e->getMessage());
            $this->assertStringNotContainsString($secretKey, $e->getMessage());
        }
    }

    /**
     * 11. BiteshipService retrieves tracking via GET /v1/trackings/{id}.
     */
    public function test_biteship_get_tracking_success(): void
    {
        Config::set('services.biteship.api_key', 'biteship_test.secret_sandbox_key');
        Config::set('services.biteship.base_url', 'https://api.biteship.com');

        Http::fake([
            'https://api.biteship.com/v1/trackings/bsh-track-001' => Http::response([
                'success' => true,
                'object' => 'tracking',
                'id' => 'bsh-track-001',
                'order_id' => 'bsh-order-001',
                'waybill_id' => 'AWB-998877',
                'link' => 'https://biteship.com/track/bsh-track-001',
                'courier' => [
                    'company' => 'jne',
                    'type' => 'reg',
                    'name' => 'JNE Regular',
                ],
                'history' => [
                    [
                        'note' => 'Package picked up',
                        'status' => 'picked',
                        'updated_at' => '2026-11-28T09:00:00+07:00',
                    ],
                    [
                        'note' => 'In transit to destination hub',
                        'status' => 'inTransit',
                        'updated_at' => '2026-11-28T10:00:00+07:00',
                    ],
                ],
            ], 200),
        ]);

        $service = new BiteshipService();
        $result = $service->getTracking('bsh-track-001');

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.biteship.com/v1/trackings/bsh-track-001'
                && $request->method() === 'GET'
                && $request->hasHeader('Authorization', 'Bearer biteship_test.secret_sandbox_key');
        });

        $this->assertEquals('bsh-order-001', $result['biteship_order_id']);
        $this->assertEquals('bsh-track-001', $result['biteship_tracking_id']);
        $this->assertEquals('AWB-998877', $result['waybill_id']);
        $this->assertEquals('in_transit', $result['status']);
        $this->assertCount(2, $result['history']);
    }

    /**
     * 12. BiteshipService handles Retrieve Tracking error and invalid JSON responses.
     */
    public function test_biteship_get_tracking_error_and_invalid_json(): void
    {
        $secretKey = 'biteship_test.secret_sandbox_key';
        Config::set('services.biteship.api_key', $secretKey);
        Config::set('services.biteship.base_url', 'https://api.biteship.com');

        Http::fake([
            'https://api.biteship.com/v1/trackings/missing-id' => Http::response([
                'success' => false,
                'error' => 'Tracking not found',
            ], 404),
            'https://api.biteship.com/v1/trackings/bad-json' => Http::response('<html>Bad Gateway</html>', 502),
        ]);

        $service = new BiteshipService();

        try {
            $service->getTracking('missing-id');
            $this->fail('Expected Exception for 404 tracking was not thrown.');
        } catch (Exception $e) {
            $this->assertStringContainsString('Tracking not found', $e->getMessage());
            $this->assertStringNotContainsString($secretKey, $e->getMessage());
        }

        try {
            $service->getTracking('bad-json');
            $this->fail('Expected Exception for invalid JSON was not thrown.');
        } catch (Exception $e) {
            $this->assertStringContainsString('invalid response (HTTP 502)', $e->getMessage());
            $this->assertStringNotContainsString($secretKey, $e->getMessage());
        }
    }

    /**
     * 13. BiteshipService maps Biteship statuses consistently and Shipment persists Biteship fields.
     */
    public function test_biteship_status_mapping_and_shipment_persistence(): void
    {
        $service = new BiteshipService();

        $this->assertEquals('pending', $service->mapStatus('confirmed'));
        $this->assertEquals('pending', $service->mapStatus('allocated'));
        $this->assertEquals('pending', $service->mapStatus('picking_up'));
        $this->assertEquals('pending', $service->mapStatus('pickingUp'));
        $this->assertEquals('shipped', $service->mapStatus('picked'));
        $this->assertEquals('in_transit', $service->mapStatus('in_transit'));
        $this->assertEquals('in_transit', $service->mapStatus('inTransit'));
        $this->assertEquals('in_transit', $service->mapStatus('droppingOff'));
        $this->assertEquals('delivered', $service->mapStatus('delivered'));
        $this->assertEquals('cancelled', $service->mapStatus('cancelled'));
        $this->assertEquals('cancelled', $service->mapStatus('courierNotFound'));
        $this->assertEquals('pending', $service->mapStatus('unknown_status'));

        $customer = User::factory()->create();
        $order = $this->createPaidOrder($customer);

        $shipment = Shipment::create([
            'order_id' => $order->id,
            'provider' => 'biteship',
            'biteship_order_id' => 'bsh-order-999',
            'biteship_tracking_id' => 'bsh-track-999',
            'waybill_id' => 'AWB-999',
            'courier_code' => 'jne',
            'courier_service' => 'reg',
            'courier_name' => 'JNE Regular',
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('shipments', [
            'id' => $shipment->id,
            'biteship_order_id' => 'bsh-order-999',
            'biteship_tracking_id' => 'bsh-track-999',
        ]);

        $this->assertTrue(Shipment::isValidStatusTransition('pending', 'shipped'));
        $this->assertFalse(Shipment::isValidStatusTransition('delivered', 'in_transit'));
    }

    /**
     * 14. Missing origin warehouse configuration prevents API call and shows admin error.
     */
    public function test_missing_origin_configuration_prevents_api_call(): void
    {
        $this->configureValidBiteship();
        Config::set('services.biteship.origin.address', '');

        $admin = User::factory()->create(['is_admin' => true]);
        $customer = User::factory()->create();
        $order = $this->createPaidOrder($customer);

        Http::fake();

        $response = $this->actingAs($admin)->post(route('admin.orders.shipment.store', $order->order_number), [
            'courier_option' => 'jne|reg',
        ]);

        $response->assertRedirect(route('admin.orders.show', $order->order_number));
        $response->assertSessionHas('error');
        Http::assertNothingSent();
        $this->assertDatabaseMissing('shipments', ['order_id' => $order->id]);
    }

    /**
     * 15. Order API validation and authentication failures do not create local shipments.
     */
    public function test_admin_shipment_handles_api_validation_and_auth_failures(): void
    {
        $this->configureValidBiteship();
        $admin = User::factory()->create(['is_admin' => true]);
        $customer = User::factory()->create();
        $order = $this->createPaidOrder($customer);

        // Validation error (400)
        Http::fake([
            'https://api.biteship.com/v1/orders' => Http::response([
                'success' => false,
                'error' => 'Destination postal code invalid',
            ], 400),
        ]);

        $resp400 = $this->actingAs($admin)->post(route('admin.orders.shipment.store', $order->order_number), [
            'courier_option' => 'jne|reg',
        ]);
        $resp400->assertRedirect(route('admin.orders.show', $order->order_number));
        $resp400->assertSessionHas('error');
        $this->assertDatabaseMissing('shipments', ['order_id' => $order->id]);

        // Auth error (401)
        Http::fake([
            'https://api.biteship.com/v1/orders' => Http::response([
                'success' => false,
                'error' => 'Invalid API key',
            ], 401),
        ]);

        $resp401 = $this->actingAs($admin)->post(route('admin.orders.shipment.store', $order->order_number), [
            'courier_option' => 'jne|reg',
        ]);
        $resp401->assertRedirect(route('admin.orders.show', $order->order_number));
        $resp401->assertSessionHas('error');
        $this->assertStringNotContainsString('biteship_test.', (string) session('error'));
        $this->assertDatabaseMissing('shipments', ['order_id' => $order->id]);
    }

    /**
     * 16. Network timeout during Order API call does not create local shipment.
     */
    public function test_admin_shipment_handles_network_timeout(): void
    {
        $this->configureValidBiteship();
        $admin = User::factory()->create(['is_admin' => true]);
        $customer = User::factory()->create();
        $order = $this->createPaidOrder($customer);

        Http::fake([
            'https://api.biteship.com/v1/orders' => function () {
                throw new ConnectionException('Connection timed out');
            },
        ]);

        $response = $this->actingAs($admin)->post(route('admin.orders.shipment.store', $order->order_number), [
            'courier_option' => 'jne|reg',
        ]);

        $response->assertRedirect(route('admin.orders.show', $order->order_number));
        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('shipments', ['order_id' => $order->id]);
    }

    /**
     * 17. Unsupported courier/service pair is rejected before API call.
     */
    public function test_unsupported_courier_service_is_rejected(): void
    {
        $this->configureValidBiteship();
        $admin = User::factory()->create(['is_admin' => true]);
        $customer = User::factory()->create();
        $order = $this->createPaidOrder($customer);

        Http::fake();

        $response = $this->actingAs($admin)->post(route('admin.orders.shipment.store', $order->order_number), [
            'courier_option' => 'jne|instant_fake',
        ]);

        $response->assertRedirect(route('admin.orders.show', $order->order_number));
        $response->assertSessionHas('error');
        Http::assertNothingSent();
    }

    /**
     * 18. Recovery from cached partial failure persists shipment without duplicate Biteship API call.
     */
    public function test_partial_failure_recovery_avoids_duplicate_biteship_order(): void
    {
        $this->configureValidBiteship();
        $admin = User::factory()->create(['is_admin' => true]);
        $customer = User::factory()->create();
        $order = $this->createPaidOrder($customer);

        Cache::put("biteship_pending_persist:{$order->order_number}", [
            'biteship_order_id' => 'bsh-recovered-001',
            'biteship_tracking_id' => 'bsh-track-rec-001',
            'waybill_id' => 'AWB-REC-001',
            'courier_code' => 'jne',
            'courier_service' => 'reg',
            'courier_name' => 'JNE Reguler',
            'tracking_url' => 'https://biteship.com/track/bsh-track-rec-001',
            'status' => 'pending',
            'history' => [],
            'payload' => ['id' => 'bsh-recovered-001'],
        ], now()->addHour());

        Http::fake();

        $response = $this->actingAs($admin)->post(route('admin.orders.shipment.store', $order->order_number), [
            'courier_option' => 'jne|reg',
        ]);

        $response->assertRedirect(route('admin.orders.show', $order->order_number));
        $response->assertSessionHas('success');

        Http::assertNothingSent();
        $this->assertDatabaseHas('shipments', [
            'order_id' => $order->id,
            'biteship_order_id' => 'bsh-recovered-001',
            'biteship_tracking_id' => 'bsh-track-rec-001',
        ]);
        $this->assertFalse(Cache::has("biteship_pending_persist:{$order->order_number}"));
    }

    /**
     * 19. Missing or invalid product weight_grams prevents shipment creation with a clear error.
     */
    public function test_missing_product_weight_grams_prevents_shipment_creation(): void
    {
        $this->configureValidBiteship();
        $admin = User::factory()->create(['is_admin' => true]);
        $customer = User::factory()->create();
        $order = $this->createPaidOrder($customer);

        $product = $order->orderItems->first()->productVariant->product;
        $product->update(['weight_grams' => null]);

        Http::fake();

        $response = $this->actingAs($admin)->post(route('admin.orders.shipment.store', $order->order_number), [
            'courier_option' => 'jne|reg',
        ]);

        $response->assertRedirect(route('admin.orders.show', $order->order_number));
        $response->assertSessionHas('error');
        $this->assertStringContainsString($product->name, (string) session('error'));
        $this->assertStringContainsString('weight_grams', (string) session('error'));

        Http::assertNothingSent();
        $this->assertDatabaseMissing('shipments', ['order_id' => $order->id]);
    }

    /**
     * 20. Empty-body Biteship webhook verification request returns HTTP 200.
     */
    public function test_biteship_webhook_empty_body_verification_returns_200(): void
    {
        Config::set('services.biteship.webhook_signature_key', 'X-Biteship-Signature');
        Config::set('services.biteship.webhook_signature_secret', 'super-secret-value');

        $response = $this->call('POST', route('webhooks.biteship'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], '');

        $response->assertStatus(200)
            ->assertJson(['status' => 'success']);
    }

    /**
     * 21. Valid order.status webhook updates shipment, order status, timestamps, and history.
     */
    public function test_biteship_webhook_order_status_updates_shipment(): void
    {
        Config::set('services.biteship.webhook_signature_key', 'X-Biteship-Signature');
        Config::set('services.biteship.webhook_signature_secret', 'webhook-secret-123');

        $customer = User::factory()->create();
        $order = $this->createPaidOrder($customer);

        $shipment = Shipment::create([
            'order_id' => $order->id,
            'provider' => 'biteship',
            'biteship_order_id' => 'bsh-wh-order-1',
            'courier_code' => 'jne',
            'courier_service' => 'reg',
            'status' => 'pending',
        ]);

        $response = $this->withHeaders([
            'X-Biteship-Signature' => 'webhook-secret-123',
            'X-Biteship-Delivery-Id' => 'deliv-status-001',
        ])->postJson(route('webhooks.biteship'), [
            'event' => 'order.status',
            'order_id' => 'bsh-wh-order-1',
            'courier_tracking_id' => 'bsh-wh-track-1',
            'courier_waybill_id' => 'AWB-WH-001',
            'status' => 'droppingOff',
            'updated_at' => '2026-11-28T10:15:00+07:00',
        ]);

        $response->assertStatus(200);

        $shipment->refresh();
        $order->refresh();

        $this->assertEquals('in_transit', $shipment->status);
        $this->assertEquals('bsh-wh-track-1', $shipment->biteship_tracking_id);
        $this->assertEquals('AWB-WH-001', $shipment->waybill_id);
        $this->assertNotNull($shipment->shipped_at);
        $this->assertCount(1, $shipment->history);
        $this->assertEquals('shipped', $order->order_status);
        $this->assertEquals('paid', $order->paymentStatus());
    }

    /**
     * Configure a valid Biteship webhook signature key/secret and return the matching header.
     *
     * @return array<string, string>
     */
    private function biteshipWebhookSignatureHeaders(): array
    {
        Config::set('services.biteship.webhook_signature_key', 'X-Biteship-Signature');
        Config::set('services.biteship.webhook_signature_secret', 'test-webhook-secret');

        return ['X-Biteship-Signature' => 'test-webhook-secret'];
    }

    /**
     * 22. Valid order.waybill_id webhook updates shipment waybill_id.
     */
    public function test_biteship_webhook_waybill_event_updates_waybill(): void
    {
        $headers = $this->biteshipWebhookSignatureHeaders();

        $customer = User::factory()->create();
        $order = $this->createPaidOrder($customer);

        $shipment = Shipment::create([
            'order_id' => $order->id,
            'provider' => 'biteship',
            'biteship_order_id' => 'bsh-wh-order-2',
            'courier_code' => 'jne',
            'courier_service' => 'reg',
            'status' => 'pending',
        ]);

        $response = $this->withHeaders(array_merge($headers, [
            'X-Biteship-Delivery-Id' => 'deliv-waybill-001',
        ]))->postJson(route('webhooks.biteship'), [
            'event' => 'order.waybill_id',
            'order_id' => 'bsh-wh-order-2',
            'courier_waybill_id' => 'JNE-AWB-778899',
        ]);

        $response->assertStatus(200);

        $shipment->refresh();
        $this->assertEquals('JNE-AWB-778899', $shipment->waybill_id);
        $this->assertEquals('pending', $shipment->status);
    }

    /**
     * 23. Invalid webhook signature header is rejected with 401.
     */
    public function test_biteship_webhook_invalid_signature_is_rejected(): void
    {
        Config::set('services.biteship.webhook_signature_key', 'X-Biteship-Signature');
        Config::set('services.biteship.webhook_signature_secret', 'expected-secret');

        $customer = User::factory()->create();
        $order = $this->createPaidOrder($customer);

        $shipment = Shipment::create([
            'order_id' => $order->id,
            'provider' => 'biteship',
            'biteship_order_id' => 'bsh-wh-order-3',
            'status' => 'pending',
        ]);

        $response = $this->withHeaders([
            'X-Biteship-Signature' => 'wrong-secret',
        ])->postJson(route('webhooks.biteship'), [
            'event' => 'order.status',
            'order_id' => 'bsh-wh-order-3',
            'status' => 'delivered',
        ]);

        $response->assertStatus(401);
        $this->assertEquals('pending', $shipment->refresh()->status);
    }

    /**
     * 24. Unknown Biteship order ID and unsupported events are handled safely.
     */
    public function test_biteship_webhook_unknown_order_and_unsupported_event_handled_safely(): void
    {
        $headers = $this->biteshipWebhookSignatureHeaders();

        $unknownOrderResp = $this->withHeaders($headers)->postJson(route('webhooks.biteship'), [
            'event' => 'order.status',
            'order_id' => 'non-existent-biteship-id',
            'status' => 'delivered',
        ]);
        $unknownOrderResp->assertStatus(200)
            ->assertJson(['status' => 'success']);

        $unsupportedEventResp = $this->withHeaders($headers)->postJson(route('webhooks.biteship'), [
            'event' => 'order.price',
            'order_id' => 'non-existent-biteship-id',
            'price' => 15000,
        ]);
        $unsupportedEventResp->assertStatus(200)
            ->assertJson(['status' => 'success']);
    }

    /**
     * 25. Duplicate X-Biteship-Delivery-Id is idempotent and does not reprocess.
     */
    public function test_biteship_webhook_duplicate_delivery_id_is_idempotent(): void
    {
        $headers = $this->biteshipWebhookSignatureHeaders();

        $customer = User::factory()->create();
        $order = $this->createPaidOrder($customer);

        $shipment = Shipment::create([
            'order_id' => $order->id,
            'provider' => 'biteship',
            'biteship_order_id' => 'bsh-wh-order-4',
            'status' => 'pending',
        ]);

        $payload = [
            'event' => 'order.status',
            'order_id' => 'bsh-wh-order-4',
            'status' => 'picked',
        ];

        $first = $this->withHeaders(array_merge($headers, ['X-Biteship-Delivery-Id' => 'deliv-dup-1']))
            ->postJson(route('webhooks.biteship'), $payload);
        $first->assertStatus(200);

        $second = $this->withHeaders(array_merge($headers, ['X-Biteship-Delivery-Id' => 'deliv-dup-1']))
            ->postJson(route('webhooks.biteship'), $payload);
        $second->assertStatus(200);

        $shipment->refresh();
        $this->assertEquals('shipped', $shipment->status);
        $this->assertCount(1, $shipment->history);
    }

    /**
     * 26. Unknown status does not mark shipment delivered or regress current status.
     */
    public function test_biteship_webhook_unknown_status_does_not_mark_delivered_or_regress(): void
    {
        $headers = $this->biteshipWebhookSignatureHeaders();

        $customer = User::factory()->create();
        $order = $this->createPaidOrder($customer);

        $shipment = Shipment::create([
            'order_id' => $order->id,
            'provider' => 'biteship',
            'biteship_order_id' => 'bsh-wh-order-5',
            'status' => 'in_transit',
        ]);

        $response = $this->withHeaders($headers)->postJson(route('webhooks.biteship'), [
            'event' => 'order.status',
            'order_id' => 'bsh-wh-order-5',
            'status' => 'some_unrecognized_biteship_state',
        ]);

        $response->assertStatus(200);

        $shipment->refresh();
        $this->assertEquals('in_transit', $shipment->status);
        $this->assertNull($shipment->delivered_at);
    }
}
