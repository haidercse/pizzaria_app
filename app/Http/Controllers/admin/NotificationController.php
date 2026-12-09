<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Services\ShiftNotifier;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /** Notification e click: read mark kore oi shift er week er "My Shift" page e niye jay. */
    public function open(Request $request, string $id)
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        $date = ShiftNotifier::targetDate($notification);

        return redirect()->route('shift.employee', $date ? ['start_date' => $date] : []);
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }
}
