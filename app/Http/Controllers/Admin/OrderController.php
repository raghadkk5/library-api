<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\OrderFilterRequest;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Http\Requests\UpdatePaymentStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderStatusService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;

/**
 * Order management for the library owner (admin).
 */
class OrderController extends Controller
{
    use ApiResponseTrait;

    public function __construct(private readonly OrderStatusService $statusService) {}

    public function index(OrderFilterRequest $request): JsonResponse
    {
        $orders = Order::with(['user', 'items.book'])
            ->when($request->validated('status'), fn ($query, $status) => $query->where('status', $status))
            ->latest('id')
            ->paginate(15)
            ->through(fn (Order $order) => new OrderResource($order));

        return $this->successResponse($orders, __('messages.success'));
    }

    public function show(Order $order): JsonResponse
    {
        return $this->successResponse(
            new OrderResource($order->load(['user', 'items.book'])),
            __('messages.success')
        );
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): JsonResponse
    {
        $status = OrderStatus::from($request->validated('status'));
        $order = $this->statusService->changeStatus($order, $status);

        return $this->successResponse(
            new OrderResource($order->load('user')),
            __('messages.order_status_updated')
        );
    }

    public function updatePaymentStatus(UpdatePaymentStatusRequest $request, Order $order): JsonResponse
    {
        $order->update([
            'payment_status' => PaymentStatus::from($request->validated('payment_status')),
        ]);

        return $this->successResponse(
            new OrderResource($order->load(['user', 'items.book'])),
            __('messages.payment_status_updated')
        );
    }
}
