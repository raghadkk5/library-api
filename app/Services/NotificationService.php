<?php

namespace App\Services;
use App\Models\Notification;
use App\Models\User;
use Carbon\Carbon;

class NotificationService
{
    public static function notifyAdminNewOrder(int $orderId, string $borrowerName): void
    {
        $admins = User::where('role','admin')->get();

        foreach ($admins as $admin){
            Notification::create([
                'user_id' => $admin->id,
                'title' => 'طلب استعارة جديد',
                'type' => 'new_order',
                'body' => "قام {$borrowerName} بإنشاء طلب استعارة جديد رقم #{$orderId}.",
                'is_read' => false,
                'order_id' => $orderId,
            ]);
        }
    }

    public static function notifyUserReturnReminder(int $userId, string $bookTitle, string $returnDate): void{
        $daysLeft = Carbon::now()->startOfDay()->diffInDays(Carbon::parse($returnDate)->startOfDay(), false);

        if($daysLeft>0){
            $message = "متبقي ({$daysLeft})أيام لإرجاع كتاب ({$bookTitle}).";
        } else if($daysLeft == 0){
            $message = "اليوم هو الموعد النهائي لإرجاع كتاب ({$bookTitle}).";
        }else{
            $overdueDays = ads($daysLeft);
            $message = " لقد تأخرت {$overdueDays}أيام عن موعد إرجاع كتاب ({$bookTitle}).";
        }
        Notification::create([
            'user_id'=> $userId,
            'title' => 'تذكير بموعد إرجاع كتاب',
            'type' => 'return_reminder',
            'body' => $message,
            'is_read' => false,

        ]);
    }
}