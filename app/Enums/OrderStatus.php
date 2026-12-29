<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Preparing = 'preparing'; // قيد التحضير
    case Shipped = 'shipped';     // تم الإرسال
    case Received = 'received';   // مستلمة

    /**
     * The only status an order is allowed to move to from this one.
     * An order can only move forward: preparing -> shipped -> received.
     */
    public function next(): ?self
    {
        return match ($this) {
            self::Preparing => self::Shipped,
            self::Shipped => self::Received,
            self::Received => null,
        };
    }
}
