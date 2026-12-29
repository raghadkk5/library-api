<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Unpaid = 'unpaid'; // غير مدفوع
    case Paid = 'paid';     // مدفوع
}
