<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'book_id' => $this->book_id,
            'book' => $this->whenLoaded('book'),
            'quantity' => $this->quantity,
            'unit_price' => $this->unit_price,
            'return_date' => $this->return_date->toDateString(),
        ];
    }
}
