<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\StaffNotices;

class NotificationController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $pendingOrders = $user->can_do('orders.view')
            ? Order::where('status', 'PENDING')->latest('id')->limit(10)->get()
            : collect();

        return view('notifications.index', [
            'notices'       => StaffNotices::for($user),
            'pendingOrders' => $pendingOrders,
        ]);
    }
}
