<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\BiteshipService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BiteshipWebhookController extends Controller
{
    /**
     * Handle incoming Biteship webhook notifications.
     */
    public function handle(Request $request, BiteshipService $biteshipService): JsonResponse
    {
        $rawContent = trim((string) $request->getContent());
        $payload = $request->json()->all();

        // 1. Allow empty-body installation verification ping from Biteship Dashboard
        if ($rawContent === '' && empty($payload)) {
            Log::info('Biteship Webhook installation verification received');

            return response()->json([
                'status' => 'success',
                'message' => 'Biteship webhook endpoint verified.',
            ], 200);
        }

        // 2. Validate optional Biteship Headers Signature Key & Secret using constant-time comparison
        if (!$this->verifySignatureHeader($request)) {
            Log::warning('Biteship Webhook signature verification failed', [
                'delivery_id' => $request->header('X-Biteship-Delivery-Id'),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Invalid webhook signature.',
            ], 401);
        }

        if (!is_array($payload) || empty($payload)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid JSON payload.',
            ], 400);
        }

        // 3. Idempotency check using X-Biteship-Delivery-Id
        $deliveryId = trim((string) $request->header('X-Biteship-Delivery-Id', ''));
        $idempotencyKey = $deliveryId !== '' ? "biteship_webhook_delivery:{$deliveryId}" : null;

        if ($idempotencyKey !== null && Cache::has($idempotencyKey)) {
            Log::info('Biteship Webhook duplicate delivery skipped', [
                'delivery_id' => $deliveryId,
                'event' => $payload['event'] ?? null,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Duplicate webhook delivery already processed.',
            ], 200);
        }

        $event = strtolower(trim((string) ($payload['event'] ?? '')));
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : $payload;
        $biteshipOrderId = trim((string) ($data['order_id'] ?? $payload['order_id'] ?? ''));

        Log::info('Biteship Webhook received', [
            'event' => $event !== '' ? $event : 'unknown',
            'biteship_order_id' => $biteshipOrderId !== '' ? $biteshipOrderId : null,
            'delivery_id' => $deliveryId !== '' ? $deliveryId : null,
        ]);

        // 4. Handle unsupported events safely
        if (!in_array($event, ['order.status', 'order.waybill_id'], true)) {
            if ($idempotencyKey !== null) {
                Cache::put($idempotencyKey, true, now()->addDays(7));
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Event ignored.',
            ], 200);
        }

        if ($biteshipOrderId === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'Missing Biteship order_id.',
            ], 400);
        }

        // 5. Match shipment strictly by shipments.biteship_order_id
        $shipment = Shipment::with('order')->where('biteship_order_id', $biteshipOrderId)->first();

        if (!$shipment) {
            Log::warning('Biteship Webhook shipment not found', [
                'event' => $event,
                'biteship_order_id' => $biteshipOrderId,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Shipment not found; ignored.',
            ], 200);
        }

        try {
            if ($event === 'order.status') {
                $rawStatus = trim((string) ($data['status'] ?? $payload['status'] ?? ''));
                if ($rawStatus === '') {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Missing status for order.status event.',
                    ], 400);
                }

                $this->processOrderStatus($shipment, $rawStatus, $data, $payload, $biteshipService);
            } elseif ($event === 'order.waybill_id') {
                $waybillId = trim((string) (
                    $data['courier_waybill_id']
                    ?? $data['waybill_id']
                    ?? $payload['courier_waybill_id']
                    ?? $payload['waybill_id']
                    ?? ''
                ));

                if ($waybillId === '') {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Missing waybill_id for order.waybill_id event.',
                    ], 400);
                }

                $this->processWaybillId($shipment, $waybillId, $data, $payload);
            }

            if ($idempotencyKey !== null) {
                Cache::put($idempotencyKey, true, now()->addDays(7));
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Webhook processed successfully.',
            ], 200);
        } catch (Exception $e) {
            Log::error('Biteship Webhook processing error', [
                'event' => $event,
                'biteship_order_id' => $biteshipOrderId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Unable to process webhook.',
            ], 500);
        }
    }

    /**
     * Validate Biteship custom signature header when configured.
     */
    protected function verifySignatureHeader(Request $request): bool
    {
        $headerName = trim((string) config('services.biteship.webhook_signature_key', ''));
        $expectedSecret = (string) config('services.biteship.webhook_signature_secret', '');

        if ($headerName === '' && $expectedSecret === '') {
            return app()->environment('local');
        }

        if ($headerName === '' || $expectedSecret === '') {
            return false;
        }

        $incomingSecret = (string) $request->header($headerName, '');

        return $incomingSecret !== '' && hash_equals($expectedSecret, $incomingSecret);
    }

    /**
     * Process an order.status webhook event safely without regressing status.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $payload
     */
    protected function processOrderStatus(
        Shipment $shipment,
        string $rawStatus,
        array $data,
        array $payload,
        BiteshipService $biteshipService
    ): void {
        $mappedStatus = $biteshipService->mapStatus($rawStatus);

        DB::transaction(function () use ($shipment, $rawStatus, $mappedStatus, $data, $payload) {
            $shipment->refresh();
            $currentStatus = $shipment->status ?? 'pending';

            $updateData = [
                'payload' => $payload,
            ];

            $waybill = trim((string) ($data['courier_waybill_id'] ?? $data['waybill_id'] ?? ''));
            if ($waybill !== '' && empty($shipment->waybill_id)) {
                $updateData['waybill_id'] = $waybill;
            }

            $trackingId = trim((string) ($data['courier_tracking_id'] ?? $data['tracking_id'] ?? ''));
            if ($trackingId !== '' && empty($shipment->biteship_tracking_id)) {
                $updateData['biteship_tracking_id'] = $trackingId;
            }

            if (Shipment::isValidStatusTransition($currentStatus, $mappedStatus)) {
                $updateData['status'] = $mappedStatus;

                if (in_array($mappedStatus, ['shipped', 'in_transit'], true) && !$shipment->shipped_at) {
                    $updateData['shipped_at'] = now();
                }

                if ($mappedStatus === 'delivered' && !$shipment->delivered_at) {
                    $updateData['delivered_at'] = now();
                }

                $order = $shipment->order;
                if ($order) {
                    if (in_array($mappedStatus, ['shipped', 'in_transit'], true) && in_array($order->order_status, ['processing', 'packed'], true)) {
                        $order->update(['order_status' => 'shipped']);
                    } elseif ($mappedStatus === 'delivered' && in_array($order->order_status, ['processing', 'packed', 'shipped'], true)) {
                        $order->update(['order_status' => 'delivered']);
                    }
                }
            }

            $history = is_array($shipment->history) ? $shipment->history : [];
            $history[] = [
                'status' => $rawStatus,
                'note' => "Webhook status update: {$rawStatus}",
                'updated_at' => (string) ($data['updated_at'] ?? now()->toIso8601String()),
            ];
            $updateData['history'] = $history;

            $shipment->update($updateData);
        });
    }

    /**
     * Process an order.waybill_id webhook event.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $payload
     */
    protected function processWaybillId(
        Shipment $shipment,
        string $waybillId,
        array $data,
        array $payload
    ): void {
        DB::transaction(function () use ($shipment, $waybillId, $data, $payload) {
            $shipment->refresh();

            $updateData = [
                'waybill_id' => $waybillId,
                'payload' => $payload,
            ];

            $trackingId = trim((string) ($data['courier_tracking_id'] ?? $data['tracking_id'] ?? ''));
            if ($trackingId !== '' && empty($shipment->biteship_tracking_id)) {
                $updateData['biteship_tracking_id'] = $trackingId;
            }

            $shipment->update($updateData);
        });
    }
}
