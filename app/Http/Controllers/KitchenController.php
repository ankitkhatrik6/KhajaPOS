<?php

namespace App\Http\Controllers;

use App\Models\KitchenOrder;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class KitchenController extends Controller
{
    /**
     * Kitchen Display Screen (KDS) — shows active orders for kitchen staff.
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        if (!$user->canUseKitchen()) {
            return redirect()->back()->with('error', 'You do not have access to the kitchen display.');
        }

        // Mark all kitchen order notifications as read when kitchen staff views the KDS
        $user->notifications()->where('type', 'kitchen_order')->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);

        $query = KitchenOrder::with(['waiter', 'items.menuItem'])->active()->latest();

        $filter = $request->get('filter', 'pending');
        if ($filter === 'all') {
            $query = KitchenOrder::with(['waiter', 'items.menuItem'])->latest();
        } elseif ($filter === 'pending') {
            $query->pending();
        } elseif ($filter === 'preparing') {
            $query->preparing();
        } elseif ($filter === 'ready') {
            $query->ready();
        }

        $orders = $query->paginate(20)->withQueryString();

        $unreadCount = $user->unreadNotifications()->count();

        return view('kitchen.index', compact('orders', 'unreadCount', 'filter', 'user'));
    }

    /**
     * Mark an order as preparing (acknowledged by kitchen).
     */
    public function prepare(Request $request, KitchenOrder $order)
    {
        if (!Auth::user()->canUseKitchen()) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['error' => 'Unauthorized.'], 403);
            }
            return back()->with('error', 'You do not have access to the kitchen.');
        }

        if ($order->status !== 'pending') {
            $message = 'Only pending orders can be marked as preparing.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['error' => $message], 422);
            }
            return back()->with('error', $message);
        }

        $order->update(['status' => 'preparing']);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'status' => 'preparing', 'order' => $order->order_number]);
        }

        return back()->with('success', "Order {$order->order_number} is now being prepared.");
    }

    /**
     * Mark an order as ready — notifies the waiter.
     */
    public function ready(Request $request, KitchenOrder $order)
    {
        if (!Auth::user()->canUseKitchen()) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['error' => 'Unauthorized.'], 403);
            }
            return back()->with('error', 'You do not have access to the kitchen.');
        }

        if (!in_array($order->status, ['pending', 'preparing'])) {
            $message = 'Only pending or preparing orders can be marked ready.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['error' => $message], 422);
            }
            return back()->with('error', $message);
        }

        $order->update([
            'status' => 'ready',
            'ready_at' => now(),
        ]);

        // Notify the waiter that their order is ready
        $waiter = $order->waiter;
        if ($waiter) {
            Notification::create([
                'user_id' => $waiter->id,
                'type' => 'order_ready',
                'title' => 'Order Ready',
                'message' => "Order {$order->order_number} for {$order->customer_name} is ready for pickup.",
                'url' => route('orders.show', $order->id),
                'is_read' => false,
            ]);
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'status' => 'ready', 'order' => $order->order_number]);
        }

        return back()->with('success', "Order {$order->order_number} marked ready — waiter notified.");
    }

    /**
     * Kitchen stats for the dashboard widget.
     */
    public function stats()
    {
        if (!Auth::user()->canUseKitchen()) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        return response()->json([
            'pending' => KitchenOrder::pending()->count(),
            'preparing' => KitchenOrder::preparing()->count(),
            'ready' => KitchenOrder::ready()->count(),
            'total_active' => KitchenOrder::active()->count(),
        ]);
    }
}
