<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user' => new UserResource($this->whenLoaded('user')),
            'status' => $this->status->value,
            'payment_status' => $this->payment_status->value,
            'location' => $this->location,
            'payment_info' => $this->payment_info,
            'total_price' => $this->total_price,
            'stock_deducted' => $this->stock_deducted,
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at,
        ];
    }
}
