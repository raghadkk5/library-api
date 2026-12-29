<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Http\Requests\OrderFilterRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\OrderStatusService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Orders of the logged-in borrower.
 */
class OrderController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly OrderService $orders,
        private readonly OrderStatusService $statusService,
    ) {}

    public function index(OrderFilterRequest $request): JsonResponse
    {
        $orders = $request->user()->orders()
            ->with('items.book')
            ->when($request->validated('status'), fn ($query, $status) => $query->where('status', $status))
            ->latest('id')
            ->paginate(15)
            ->through(fn (Order $order) => new OrderResource($order));

        return $this->successResponse($orders, __('messages.success'));
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $order = $this->orders->create($request->user(), $request->validated());

        return $this->successResponse(new OrderResource($order), __('messages.order_created'), 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        // Searching inside the user's own orders: someone else's order gives 404.
        $order = $request->user()->orders()->with('items.book')->findOrFail($id);

        return $this->successResponse(new OrderResource($order), __('messages.success'));
    }

    /**
     * The borrower confirms the order was received (only possible after it was shipped).
     */
    public function receive(Request $request, int $id): JsonResponse
    {
        $order = $request->user()->orders()->findOrFail($id);
        $order = $this->statusService->changeStatus($order, OrderStatus::Received);

        return $this->successResponse(new OrderResource($order), __('messages.order_status_updated'));
    }
}
