<?php

namespace App\Services;

use App\Models\Order;
use Exception;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BiteshipService
{
    protected string $apiKey;
    protected string $baseUrl;
    protected string $webhookSecret;
    protected int $connectTimeout = 10;
    protected int $timeout = 15;

    public function __construct()
    {
        $this->apiKey = trim((string) config('services.biteship.api_key', ''));
        $this->baseUrl = rtrim(trim((string) config('services.biteship.base_url', 'https://api.biteship.com')), '/');
        $this->webhookSecret = trim((string) config('services.biteship.webhook_secret', ''));
    }

    /**
     * Determine whether Biteship API configuration is present and valid.
     */
    public function isConfigured(): bool
    {
        if ($this->apiKey === '' || $this->baseUrl === '') {
            return false;
        }

        if (filter_var($this->baseUrl, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $host = parse_url($this->baseUrl, PHP_URL_HOST);

        if (!is_string($host) || $host === '' || str_contains(strtolower($host), 'api-sandbox.biteship.com')) {
            return false;
        }

        return true;
    }

    /**
     * Determine whether the configured API key is a Biteship Sandbox (Testing Mode) key.
     */
    public function isSandbox(): bool
    {
        return str_starts_with($this->apiKey, 'biteship_test.');
    }

    /**
     * Determine whether origin warehouse configuration is complete and valid.
     */
    public function hasOriginConfig(): bool
    {
        $origin = $this->getOriginConfig();

        if (
            $origin['contact_name'] === ''
            || $origin['contact_phone'] === ''
            || $origin['address'] === ''
            || $origin['postal_code'] === ''
        ) {
            return false;
        }

        return preg_match('/^\d{5}$/', $origin['postal_code']) === 1;
    }

    /**
     * Get normalized origin warehouse configuration.
     *
     * @return array{contact_name: string, contact_phone: string, address: string, postal_code: string}
     */
    public function getOriginConfig(): array
    {
        $origin = (array) config('services.biteship.origin', []);

        return [
            'contact_name' => trim((string) ($origin['contact_name'] ?? '')),
            'contact_phone' => trim((string) ($origin['contact_phone'] ?? '')),
            'address' => trim((string) ($origin['address'] ?? '')),
            'postal_code' => trim((string) ($origin['postal_code'] ?? '')),
        ];
    }

    /**
     * Get configured courier and service pairs.
     *
     * @return array<string, array{name: string, services: array<string, string>}>
     */
    public function supportedCouriers(): array
    {
        return (array) config('services.biteship.couriers', []);
    }

    /**
     * Check whether a courier company and service type pair is supported by configuration.
     */
    public function isSupportedCourierService(string $courierCompany, string $courierType): bool
    {
        $couriers = $this->supportedCouriers();

        return isset($couriers[$courierCompany]['services'][$courierType]);
    }

    /**
     * Build a Biteship Order API payload from an Order and selected courier/service.
     *
     * @return array<string, mixed>
     *
     * @throws Exception
     */
    public function buildOrderPayload(
        Order $order,
        string $courierCompany,
        string $courierType,
        string $deliveryType = 'now'
    ): array {
        if (!$this->hasOriginConfig()) {
            throw new Exception('Origin warehouse configuration is incomplete. Please configure BITESHIP_ORIGIN_* in .env.');
        }

        if (!$this->isSupportedCourierService($courierCompany, $courierType)) {
            throw new Exception("Unsupported courier/service pair: {$courierCompany} ({$courierType}).");
        }

        $order->loadMissing(['shippingAddress', 'orderItems.productVariant.product', 'user']);

        if (!$order->shippingAddress) {
            throw new Exception('Order does not have a shipping address.');
        }

        $destPostalDigits = preg_replace('/\D/', '', (string) $order->shippingAddress->postal_code);
        if ($destPostalDigits === '' || strlen($destPostalDigits) < 5) {
            throw new Exception('Destination postal code must be a valid numeric postal code.');
        }

        if ($order->orderItems->isEmpty()) {
            throw new Exception('Order has no items to ship.');
        }

        $items = [];

        foreach ($order->orderItems as $item) {
            $weightGrams = (int) ($item->productVariant?->product?->weight_grams ?? 0);

            if ($weightGrams < 1) {
                throw new Exception("Product '{$item->product_name}' is missing a valid weight in grams (weight_grams). Please update the product specifications before creating a shipment.");
            }

            $items[] = [
                'name' => trim("{$item->product_name} - {$item->variant_name}"),
                'description' => $item->sku ? "SKU: {$item->sku}" : $item->product_name,
                'value' => (int) $item->unit_price,
                'quantity' => (int) $item->quantity,
                'weight' => $weightGrams,
            ];
        }

        $origin = $this->getOriginConfig();
        $destinationAddress = trim(implode(', ', array_filter([
            $order->shippingAddress->address,
            $order->shippingAddress->city,
            $order->shippingAddress->province,
        ])));

        $payload = [
            'origin_contact_name' => $origin['contact_name'],
            'origin_contact_phone' => $origin['contact_phone'],
            'origin_address' => $origin['address'],
            'origin_postal_code' => (int) $origin['postal_code'],
            'destination_contact_name' => (string) $order->shippingAddress->recipient_name,
            'destination_contact_phone' => (string) $order->shippingAddress->phone,
            'destination_address' => $destinationAddress,
            'destination_postal_code' => (int) $destPostalDigits,
            'courier_company' => $courierCompany,
            'courier_type' => $courierType,
            'delivery_type' => $deliveryType,
            'reference_id' => (string) $order->order_number,
            'items' => $items,
        ];

        if (!empty($order->user?->email)) {
            $payload['destination_contact_email'] = (string) $order->user->email;
        }

        return $payload;
    }

    /**
     * Create a shipment order via Biteship Order API (POST /v1/orders).
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     *
     * @throws Exception
     */
    public function createOrder(array $payload): array
    {
        $this->ensureConfigured();

        $data = $this->sendRequest('post', '/v1/orders', $payload, 'createOrder');

        $courier = is_array($data['courier'] ?? null) ? $data['courier'] : [];
        $rawStatus = (string) ($data['status'] ?? 'confirmed');

        return [
            'biteship_order_id' => $data['id'] ?? null,
            'biteship_tracking_id' => $courier['tracking_id'] ?? $courier['tracking_number'] ?? null,
            'waybill_id' => $courier['waybill_id'] ?? null,
            'courier_code' => $courier['company'] ?? ($payload['courier_company'] ?? null),
            'courier_service' => $courier['type'] ?? ($payload['courier_type'] ?? null),
            'courier_name' => $courier['name'] ?? null,
            'tracking_url' => $courier['link'] ?? null,
            'status' => $this->mapStatus($rawStatus),
            'raw_status' => $rawStatus,
            'history' => is_array($courier['history'] ?? null) ? $courier['history'] : [],
            'payload' => $data,
        ];
    }

    /**
     * Retrieve order details via Biteship Order API (GET /v1/orders/{id}).
     *
     * @return array<string, mixed>
     *
     * @throws Exception
     */
    public function getOrder(string $orderId): array
    {
        $this->ensureConfigured();

        $orderId = trim($orderId);
        if ($orderId === '') {
            throw new Exception('Biteship order ID cannot be empty.');
        }

        $data = $this->sendRequest('get', '/v1/orders/' . urlencode($orderId), [], 'getOrder');

        $courier = is_array($data['courier'] ?? null) ? $data['courier'] : [];
        $rawStatus = (string) ($data['status'] ?? '');

        return [
            'biteship_order_id' => $data['id'] ?? $orderId,
            'biteship_tracking_id' => $courier['tracking_id'] ?? $courier['tracking_number'] ?? null,
            'waybill_id' => $courier['waybill_id'] ?? null,
            'courier_code' => $courier['company'] ?? null,
            'courier_service' => $courier['type'] ?? null,
            'courier_name' => $courier['name'] ?? null,
            'tracking_url' => $courier['link'] ?? null,
            'status' => $this->mapStatus($rawStatus),
            'raw_status' => $rawStatus,
            'history' => is_array($courier['history'] ?? null) ? $courier['history'] : [],
            'payload' => $data,
        ];
    }

    /**
     * Retrieve tracking details via Biteship Retrieve Tracking API (GET /v1/trackings/{id}).
     * Uses the free-in-testing-mode order tracking endpoint (NOT Public Tracking API).
     *
     * @return array<string, mixed>
     *
     * @throws Exception
     */
    public function getTracking(string $trackingId): array
    {
        $this->ensureConfigured();

        $trackingId = trim($trackingId);
        if ($trackingId === '') {
            throw new Exception('Biteship tracking ID cannot be empty.');
        }

        $data = $this->sendRequest('get', '/v1/trackings/' . urlencode($trackingId), [], 'getTracking');

        $courier = is_array($data['courier'] ?? null) ? $data['courier'] : [];
        $history = is_array($data['history'] ?? null) ? $data['history'] : [];

        // Tracking API may provide top-level status or latest status inside history
        $rawStatus = (string) ($data['status'] ?? '');
        if ($rawStatus === '' && !empty($history)) {
            $latestEvent = end($history);
            if (is_array($latestEvent)) {
                $rawStatus = (string) ($latestEvent['status'] ?? '');
            }
        }

        return [
            'biteship_order_id' => $data['order_id'] ?? null,
            'biteship_tracking_id' => $data['id'] ?? $trackingId,
            'waybill_id' => $data['waybill_id'] ?? null,
            'courier_code' => $courier['company'] ?? null,
            'courier_service' => $courier['type'] ?? null,
            'courier_name' => $courier['name'] ?? null,
            'tracking_url' => $data['link'] ?? null,
            'status' => $this->mapStatus($rawStatus),
            'raw_status' => $rawStatus,
            'history' => $history,
            'payload' => $data,
        ];
    }

    /**
     * Map Biteship status strings (snake_case or camelCase) to internal shipment statuses.
     */
    public function mapStatus(string $biteshipStatus): string
    {
        $normalized = strtolower(trim($biteshipStatus));
        // Convert camelCase boundaries (e.g. pickingUp, inTransit, droppingOff) to snake_case
        $snake = strtolower((string) preg_replace('/([a-z])([A-Z])/', '$1_$2', trim($biteshipStatus)));

        return match ($snake !== '' ? $snake : $normalized) {
            'draft', 'placed', 'confirmed', 'scheduled', 'allocated', 'picking_up', 'on_hold' => 'pending',
            'picked' => 'shipped',
            'in_transit', 'dropping_off', 'on_process', 'return_in_transit' => 'in_transit',
            'delivered' => 'delivered',
            'cancelled', 'rejected', 'courier_not_found', 'returned', 'disposed', 'lost' => 'cancelled',
            default => 'pending',
        };
    }

    /**
     * Ensure Biteship configuration is valid before making API requests.
     *
     * @throws Exception
     */
    protected function ensureConfigured(): void
    {
        if (!$this->isConfigured()) {
            throw new Exception('Biteship API configuration is missing or invalid.');
        }
    }

    /**
     * Build a configured Laravel HTTP client with Bearer authorization and timeouts.
     */
    protected function httpClient(): PendingRequest
    {
        return Http::withToken($this->apiKey)
            ->acceptJson()
            ->asJson()
            ->connectTimeout($this->connectTimeout)
            ->timeout($this->timeout);
    }

    /**
     * Execute an HTTP request to Biteship and validate the JSON response.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     *
     * @throws Exception
     */
    protected function sendRequest(string $method, string $path, array $payload, string $operation): array
    {
        $url = $this->baseUrl . $path;

        try {
            /** @var Response $response */
            $response = match (strtolower($method)) {
                'post' => $this->httpClient()->post($url, $payload),
                'get' => $this->httpClient()->get($url),
                default => throw new Exception("Unsupported HTTP method: {$method}"),
            };
        } catch (ConnectionException $e) {
            Log::warning('Biteship API connection error', [
                'operation' => $operation,
                'path' => $path,
                'error' => $this->sanitizeMessage($e->getMessage()),
            ]);

            throw new Exception('Unable to connect to Biteship API. Please try again.');
        }

        $data = $response->json();

        if (!is_array($data)) {
            Log::warning('Biteship API returned invalid JSON', [
                'operation' => $operation,
                'path' => $path,
                'http_status' => $response->status(),
            ]);

            throw new Exception("Biteship API returned an invalid response (HTTP {$response->status()}).");
        }

        if (!$response->successful() || ($data['success'] ?? true) === false) {
            $rawError = (string) ($data['error'] ?? $data['message'] ?? "HTTP {$response->status()}");
            $safeError = $this->sanitizeMessage($rawError);

            Log::warning('Biteship API error response', [
                'operation' => $operation,
                'path' => $path,
                'http_status' => $response->status(),
                'error' => $safeError,
            ]);

            throw new Exception("Biteship API error: {$safeError}");
        }

        return $data;
    }

    /**
     * Strip any accidental occurrence of the API key from log or exception messages.
     */
    protected function sanitizeMessage(string $message): string
    {
        if ($this->apiKey !== '') {
            $message = str_replace($this->apiKey, '[REDACTED]', $message);
        }

        return $message;
    }
}
