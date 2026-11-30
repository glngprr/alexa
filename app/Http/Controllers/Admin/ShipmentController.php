<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\BiteshipService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ShipmentController extends Controller
{
    /**
     * Create a new shipment for a paid order via Biteship Order API.
     */
    public function store(Request $request, Order $order, BiteshipService $biteshipService): RedirectResponse
    {
        if (!$request->user() || !$request->user()->isAdmin()) {
            abort(403, 'Unauthorized. Administrator access required.');
        }

        // 1. Verify Payment Status is 'paid'
        if ($order->paymentStatus() !== 'paid') {
            return redirect()->route('admin.orders.show', $order->order_number)
                ->with('error', 'Cannot create shipment for unpaid order.');
        }

        // 2. Prevent duplicate shipment creation
        if (!$order->canBeShipped()) {
            return redirect()->route('admin.orders.show', $order->order_number)
                ->with('error', 'This order already has an active shipment.');
        }

        // 3. Resolve courier_company & courier_type (supports either paired "company|type" or separate inputs)
        [$courierCompany, $courierType] = $this->resolveCourierSelection($request);

        if ($courierCompany === '' || $courierType === '') {
            return redirect()->route('admin.orders.show', $order->order_number)
                ->with('error', 'Please select a courier company and service.');
        }

        if (!$biteshipService->isSupportedCourierService($courierCompany, $courierType)) {
            return redirect()->route('admin.orders.show', $order->order_number)
                ->with('error', 'The selected courier and service combination is not supported.');
        }

        // 4. Verify Biteship API & Origin Warehouse configuration before calling API
        if (!$biteshipService->isConfigured()) {
            return redirect()->route('admin.orders.show', $order->order_number)
                ->with('error', 'Biteship API configuration is missing or invalid. Please check BITESHIP_API_KEY and BITESHIP_BASE_URL.');
        }

        if (!$biteshipService->hasOriginConfig()) {
            return redirect()->route('admin.orders.show', $order->order_number)
                ->with('error', 'Origin warehouse configuration is incomplete. Please configure BITESHIP_ORIGIN_CONTACT_NAME, BITESHIP_ORIGIN_CONTACT_PHONE, BITESHIP_ORIGIN_ADDRESS, and BITESHIP_ORIGIN_POSTAL_CODE.');
        }

        $lock = Cache::lock("shipment_create_{$order->id}", 30);

        if (!$lock->get()) {
            return redirect()->route('admin.orders.show', $order->order_number)
                ->with('error', 'Shipment creation is already in progress for this order. Please wait.');
        }

        $recoveryKey = "biteship_pending_persist:{$order->order_number}";

        try {
            // Re-check inside lock to prevent concurrent duplicate shipments
            $order->refresh();
            if (!$order->canBeShipped()) {
                return redirect()->route('admin.orders.show', $order->order_number)
                    ->with('error', 'This order already has an active shipment.');
            }

            // 5. Recover from any prior partial failure instead of creating a duplicate Biteship order
            $result = Cache::get($recoveryKey);

            if (!is_array($result)) {
                $payload = $biteshipService->buildOrderPayload($order, $courierCompany, $courierType);
                $result = $biteshipService->createOrder($payload);
            }

            // 6. Persist shipment record inside DB transaction
            try {
                DB::transaction(function () use ($order, $result, $courierCompany, $courierType) {
                    $order->refresh();
                    if (!$order->canBeShipped()) {
                        throw new Exception('This order already has an active shipment.');
                    }

                    $status = $result['status'] ?? 'pending';

                    $order->shipments()->create([
                        'provider' => 'biteship',
                        'biteship_order_id' => $result['biteship_order_id'] ?? null,
                        'biteship_tracking_id' => $result['biteship_tracking_id'] ?? null,
                        'waybill_id' => $result['waybill_id'] ?? null,
                        'courier_code' => $result['courier_code'] ?? $courierCompany,
                        'courier_service' => $result['courier_service'] ?? $courierType,
                        'courier_name' => $result['courier_name'] ?? strtoupper($courierCompany),
                        'status' => $status,
                        'tracking_url' => $result['tracking_url'] ?? null,
                        'history' => $result['history'] ?? [],
                        'payload' => $result['payload'] ?? null,
                        'shipped_at' => in_array($status, ['shipped', 'in_transit'], true) ? now() : null,
                    ]);

                    if (in_array($status, ['shipped', 'in_transit'], true) && $order->order_status === 'processing') {
                        $order->update(['order_status' => 'shipped']);
                    }
                });

                Cache::forget($recoveryKey);
            } catch (Throwable $dbException) {
                // Biteship order already succeeded; cache result for safe retry without duplicate API call
                if (!empty($result['biteship_order_id'])) {
                    Cache::put($recoveryKey, $result, now()->addHours(24));
                }

                Log::critical('Biteship order created but local shipment persistence failed', [
                    'order_number' => $order->order_number,
                    'biteship_order_id' => $result['biteship_order_id'] ?? null,
                    'biteship_tracking_id' => $result['biteship_tracking_id'] ?? null,
                    'error' => $dbException->getMessage(),
                ]);

                return redirect()->route('admin.orders.show', $order->order_number)
                    ->with('error', 'Shipment was created on Biteship (Order ID: ' . ($result['biteship_order_id'] ?? 'unknown') . ') but failed to save locally. Please retry to sync without creating a duplicate order.');
            }

            return redirect()->route('admin.orders.show', $order->order_number)
                ->with('success', 'Shipment successfully created via Biteship Sandbox.');
        } catch (Exception $e) {
            Log::error('Admin Shipment Creation Error', [
                'order_number' => $order->order_number,
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('admin.orders.show', $order->order_number)
                ->with('error', 'Failed to create shipment: ' . $e->getMessage());
        } finally {
            $lock->release();
        }
    }

    /**
     * Resolve courier company and service type from request parameters.
     *
     * @return array{0: string, 1: string}
     */
    protected function resolveCourierSelection(Request $request): array
    {
        $pair = trim((string) $request->input('courier_option', ''));
        if ($pair !== '' && str_contains($pair, '|')) {
            [$company, $service] = explode('|', $pair, 2);
            return [strtolower(trim($company)), strtolower(trim($service))];
        }

        return [
            strtolower(trim((string) $request->input('courier_company', ''))),
            strtolower(trim((string) $request->input('courier_type', ''))),
        ];
    }
}
