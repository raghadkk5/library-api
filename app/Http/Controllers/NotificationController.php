<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Notification;
use App\Traits\ApiResponseTrait;


class NotificationController extends Controller
{
    use ApiResponseTrait;
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $notifications = Notification::query()->where('user_id',$request->user()->id)->latest()->paginate(20);
        return $this->successResponse($notifications,'Notifications retrieved successfully');
    }

    public function markAsRead(Request $request, Notification $notification){
        if($notification->user_id !== $request->user()->id){
            return $this->errorResponse('Unauthorized',403);
        }
        $notification->update(['is_read' => true]);
        return $this->successResponse(null, 'Notification marked as read');
    }
 
}
