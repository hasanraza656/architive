<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\OrderMessage;
use App\Models\OrderReadState;
use App\Models\User;

/** Admin home: headline numbers, what is due next, and what needs attention. */
class DashboardController extends Controller
{
    public function __invoke()
    {
        $count = fn (OrderStatus ...$s) => Order::whereIn('status', array_map(fn ($x) => $x->value, $s))->listed()->count();

        $stats = [
            'customers' => User::customers()->count(),
            'orders' => Order::listed()->whereNotIn('status', [OrderStatus::Draft->value, OrderStatus::Request->value])->count(),
            'requests' => $count(OrderStatus::Request),
            'active' => $count(OrderStatus::Active, OrderStatus::Delivered),
            'completed' => $count(OrderStatus::Completed),
            'cancelled' => $count(OrderStatus::Cancelled),
            'awaiting' => $count(OrderStatus::Pending),
            'revenue' => (int) Order::listed()->whereNotNull('paid_at')->where('status', '!=', OrderStatus::Cancelled->value)->sum('total_cents'),
        ];

        $upcoming = Order::with('customer')->running()->whereNotNull('due_at')->orderBy('due_at')->limit(8)->get();
        $newRequests = Order::listed()->with('customer')->where('status', OrderStatus::Request->value)->latest('id')->limit(6)->get();
        $recent = Order::listed()->with('customer')->whereNotIn('status', [OrderStatus::Draft->value, OrderStatus::Request->value])->latest('id')->limit(6)->get();
        $activity = OrderEvent::with(['order', 'user'])->latest('id')->limit(8)->get();

        // same rule as the Inbox: every conversation with customer/team messages this person has not read yet, newest first, with the latest unread message
        $me = request()->user();
        $inbox = app(\App\Services\Chat\Inbox::class);
        $unreadTotal = $inbox->unreadCount($me);
        $unread = $inbox->newestPerConversation(
            $inbox->query($me)->orderByDesc('order_messages.id'),
            $inbox->onlyUnread($inbox->visible($me), $me)
        )->limit(8)->get();
        $unreadCounts = $inbox->onlyUnread($inbox->visible($me), $me)
            ->whereIn('order_messages.order_id', $unread->pluck('order_id'))
            ->selectRaw('order_messages.order_id, count(*) as c')->groupBy('order_messages.order_id')->pluck('c', 'order_id');
        return view('portal.admin.dashboard', compact('stats', 'upcoming', 'recent', 'activity', 'unread', 'unreadCounts', 'unreadTotal', 'newRequests'));
    }
}
