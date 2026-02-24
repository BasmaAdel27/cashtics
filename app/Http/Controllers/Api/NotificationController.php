<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $notifications = $user->notifications()->latest()->paginate(20);

        return $this->paginateResponse(
            NotificationResource::collection($notifications),
            $notifications
        );
    }

    public function markRead(Request $request, $id)
    {
        $user = $request->user();

        $notification = $user->notifications()->where('id', $id)->first();

        if (! $notification) {
            return $this->errorResponse(message: 'Notification not found', code: 404);
        }

        $notification->markAsRead();

        return $this->successResponse(message: 'Notification marked as read');
    }
}
