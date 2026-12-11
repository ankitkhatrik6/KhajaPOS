<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\KitchenOrder;
use App\Models\KitchenOrderItem;
use App\Models\MenuItem;
use App\Models\Notification;
use App\Models\RestaurantSetting;
use App\Models\Sale;
use App\Models\User;
use App\Services\SaleService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class KitchenOrderController extends Controller
{
    protected SaleService $saleService;

    public function __construct(SaleService $saleService)
    {
        $this->saleService = $saleService;
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $query = KitchenOrder::with(['waiter', 'items.menuItem', 'sale']);

        // Waiters can only see their own orders
        if ($user->isWaiter()) {
            $query->forWaiter($user);
        }

        // Kitchen staff and cashier see all active orders (not billed)
        if (!$user->isAdmin()) {
            $query->whereNotIn('status', ['billed', 'cancelled']);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('order_number', 'like', "%{$request->search}%")
                    ->orWhere('customer_name', 'like', "%{$request->search}%")
                    ->orWhere('table_number', 'like', "%{$request->search}%");
            });
        }

        $orders = $query->latest()->paginate(15)->withQueryString();
        $statuses = ['pending', 'preparing', 'ready', 'served'];

        return view('orders.index', compact('orders', 'statuses', 'user'));
    }

    public function create()
    {
        $categories = Category::where('is_active', true)
            ->whereHas('menuItems', fn ($q) => $q->where('is_available', true))
            ->get();

        $items = MenuItem::available()->with('category')->orderBy('name')->get();

        return view('orders.create', compact('categories', 'items'));
    }
    public function store(Request $request)
    {
        $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'integer', 'exists:menu_items,id,is_available,1'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'table_number' => ['nullable', 'string', 'max:20'],
            'customer_name' => ['nullable', 'string', 'max:150'],
            'customer_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $waiter = Auth::user();
        $cartItems = $request->items;
        $customerName = trim($request->customer_name ?? '') ?: 'Walk-in Customer';
        $tableNumber = $request->table_number ?: null;
        $customerNotes = $request->customer_notes ?: null;

        $subtotal = 0.00;
        $taxPercentage = (float) RestaurantSetting::get('tax_percentage', 13.00);
        $lines = [];

        foreach ($cartItems as $cartItem) {
            $item = MenuItem::find($cartItem['item_id']);
            if (!$item || !$item->is_available) {
                continue;
            }
            $qty = (float) $cartItem['quantity'];
            $lineSubtotal = round((float) $item->price * $qty, 2);
            $subtotal += $lineSubtotal;
            $lines[] = [
                'item' => $item,
                'quantity' => $qty,
                'unit_price' => (float) $item->price,
                'subtotal' => $lineSubtotal,
            ];
        }

        if (empty($lines)) {
            return back()->with('error', 'No valid items found in the order.')->withInput();
        }

        $tax = round(($subtotal * $taxPercentage) / 100, 2);
        $total = round($subtotal + $tax, 2);
        $orderNumber = $this->generateOrderNumber();

        try {
            $order = DB::transaction(function () use ($orderNumber, $waiter, $tableNumber, $customerName, $customerNotes, $subtotal, $tax, $total, $lines) {
                $order = KitchenOrder::create([
                    'order_number' => $orderNumber,
                    'waiter_id' => $waiter->id,
                    'table_number' => $tableNumber,
                    'customer_name' => $customerName,
                    'customer_notes' => $customerNotes,
                    'subtotal' => $subtotal,
                    'tax' => $tax,
                    'total' => $total,
                    'status' => 'pending',
                    'kitchen_notified_at' => now(),
                ]);

                foreach ($lines as $line) {
                    KitchenOrderItem::create([
                        'kitchen_order_id' => $order->id,
                        'menu_item_id' => $line['item']->id,
                        'item_name' => $line['item']->name,
                        'unit' => $line['item']->unit,
                        'quantity' => $line['quantity'],
                        'unit_price' => $line['unit_price'],
                        'subtotal' => $line['subtotal'],
                    ]);
                }

                return $order->load(['items.menuItem', 'waiter']);
            });

            $this->notifyKitchenStaff(
                'New Order Received',
                "Order #{$order->order_number} for {$customerName}" . ($tableNumber ? " (Table {$tableNumber})" : '') . " has been sent to the kitchen.",
                route('kitchen.index')
            );

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'redirect_url' => route('orders.show', $order->id),
                ]);
            }

            return redirect()->route('orders.show', $order->id)
                ->with('success', "Order {$order->order_number} sent to the kitchen successfully.");
        } catch (Exception $e) {
            return back()->with('error', 'Failed to send order to kitchen: ' . $e->getMessage())->withInput();
        }
    }

    public function show(KitchenOrder $order)
    {
        $order->load(['waiter', 'items.menuItem', 'sale', 'waiter.notifications']);
        $user = Auth::user();

        // Waiters can only see their own orders
        if ($user->isWaiter() && $order->waiter_id !== $user->id) {
            return back()->with('error', 'You do not have permission to view this order.');
        }

        // Mark waiter's notifications as read when viewing the order
        if ($user->isWaiter() && $order->waiter_id === $user->id) {
            $user->notifications()->where('is_read', false)->update(['is_read' => true, 'read_at' => now()]);
        }

        return view('orders.show', compact('order', 'user'));
    }
    public function serve(Request $request, KitchenOrder $order)
    {
        $user = Auth::user();
        if ($user->isWaiter() && $order->waiter_id !== $user->id) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['error' => 'Unauthorized.'], 403);
            }
            return back()->with('error', 'You can only serve your own orders.');
        }

        if (!$order->isReadyToServe()) {
            $message = 'This order cannot be served for billing.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['error' => $message], 422);
            }
            return back()->with('error', $message);
        }

        $order->update([
            'status' => 'served',
            'served_at' => now(),
        ]);

        // Clear waiter's order-ready notification when they confirm served
        $user->notifications()->where('type', 'order_ready')
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);

        // Notify billing/cashier staff that order is ready for payment
        $this->notifyBillingStaff(
            'Order Ready for Billing',
            "Order {$order->order_number} for {$order->customer_name} is served and ready for billing.",
            route('billing.ready')
        );

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'status' => 'served']);
        }

        return redirect()->route('orders.index')->with('success', "Order {$order->order_number} marked as served and sent to billing.");
    }

    public function cancel(Request $request, KitchenOrder $order)
    {
        $user = Auth::user();
        if ($user->isWaiter() && $order->waiter_id !== $user->id) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['error' => 'Unauthorized.'], 403);
            }
            return back()->with('error', 'You can only cancel your own orders.');
        }

        if ($order->status === 'billed') {
            $message = 'Cannot cancel an already billed order.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['error' => $message], 422);
            }
            return back()->with('error', $message);
        }

        $order->update(['status' => 'cancelled']);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'status' => 'cancelled']);
        }

        return redirect()->route('orders.index')->with('success', "Order {$order->order_number} cancelled.");
    }

    public function bill(Request $request, KitchenOrder $order)
    {
        if (!$order->isBillable()) {
            return back()->with('error', 'This order is not ready for billing.');
        }

        $sale = DB::transaction(function () use ($order) {
            $saleNumber = $this->generateSaleNumber();

            $sale = Sale::create([
                'sale_number' => $saleNumber,
                'user_id' => $order->waiter_id,
                'customer_name' => $order->customer_name,
                'subtotal' => $order->subtotal,
                'discount' => 0.00,
                'tax' => $order->tax,
                'total' => $order->total,
                'cost' => 0.00,
                'profit' => $order->total,
                'payment_method' => 'Cash',
                'payment_status' => 'Pending',
                'notes' => "Converted from kitchen order {$order->order_number}." . ($order->customer_notes ? " Customer notes: {$order->customer_notes}" : ''),
            ]);

            foreach ($order->items as $item) {
                \App\Models\SaleItem::create([
                    'sale_id' => $sale->id,
                    'menu_item_id' => $item->menu_item_id,
                    'item_name' => $item->item_name,
                    'unit' => $item->unit,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'unit_cost' => 0.00,
                    'subtotal' => $item->subtotal,
                    'total_cost' => 0.00,
                    'profit' => $item->subtotal,
                ]);
            }

            $order->update(['status' => 'billed', 'sale_id' => $sale->id]);

            // Create invoice for the billed order
            $invoice = \App\Models\Invoice::create([
                'invoice_number' => $this->generateInvoiceNumber(),
                'sale_id' => $sale->id,
                'subtotal' => $sale->subtotal,
                'discount' => $sale->discount,
                'tax' => $sale->tax,
                'grand_total' => $sale->total,
                'payment_method' => $sale->payment_method,
                'payment_status' => $sale->payment_status,
                'cashier_name' => $order->waiter->name,
                'customer_name' => $sale->customer_name,
                'restaurant_name' => \App\Models\RestaurantSetting::get('restaurant_name', 'Himalayan Flavors Cafe & Restaurant'),
                'restaurant_address' => \App\Models\RestaurantSetting::get('address', 'Thamel Marg - 29, Kathmandu, Nepal'),
                'restaurant_phone' => \App\Models\RestaurantSetting::get('phone', '+977-1-4412345'),
                'restaurant_pan' => \App\Models\RestaurantSetting::get('pan_number', '601234567'),
                'restaurant_vat' => \App\Models\RestaurantSetting::get('vat_number', '13% VAT Registered'),
                'invoice_footer' => \App\Models\RestaurantSetting::get('invoice_footer', 'Thank you for dining with us! Visit again. धन्‍यवाद!'),
            ]);

            return $sale->load(['items.menuItem', 'invoice']);
        });

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'sale_id' => $sale->id,
                'invoice_id' => $sale->invoice->id,
                'invoice_number' => $sale->invoice->invoice_number,
                'redirect_url' => route('invoices.show', $sale->invoice->id),
            ]);
        }

        return redirect()->route('invoices.show', $sale->invoice->id)
            ->with('success', "Order {$order->order_number} sent to billing. Invoice {$sale->invoice->invoice_number} created.");
    }
    public function notificationsCount()
    {
        $count = Auth::user()->unreadNotifications()->count();
        return response()->json(['count' => (int) $count]);
    }

    public function notificationsList()
    {
        $notifications = Auth::user()->notifications()->latest()->limit(10)->get();
        return response()->json($notifications);
    }

    public function markNotificationRead(Request $request, Notification $notification)
    {
        if ($notification->user_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }
        $notification->markAsRead();
        return response()->json(['success' => true]);
    }

    public function readAllNotifications(Request $request)
    {
        Auth::user()->notifications()->where('is_read', false)->update(['is_read' => true, 'read_at' => now()]);
        return response()->json(['success' => true]);
    }

    protected function generateOrderNumber(): string
    {
        $prefix = 'KDS-'.date('Ymd').'-';
        $maxSeq = 0;
        foreach (KitchenOrder::select(['order_number'])->where('order_number', 'like', $prefix.'%')->get() as $row) {
            $seq = (int) Str::after($row->order_number, $prefix);
            if ($seq > $maxSeq) {
                $maxSeq = $seq;
            }
        }
        return sprintf('%s%04d', $prefix, $maxSeq + 1);
    }

    protected function generateSaleNumber(): string
    {
        $prefix = 'SALE-'.date('Ymd').'-';
        $maxSeq = 0;
        foreach (Sale::select(['sale_number'])->where('sale_number', 'like', $prefix.'%')->get() as $row) {
            $seq = (int) Str::after($row->sale_number, $prefix);
            if ($seq > $maxSeq) {
                $maxSeq = $seq;
            }
        }
        return sprintf('%s%04d', $prefix, $maxSeq + 1);
    }

    protected function notifyKitchenStaff(string $title, string $message, ?string $url = null): void
    {
        $kitchenStaff = User::whereHas('role', fn ($q) => $q->where('slug', 'kitchen_staff'))->get();
        foreach ($kitchenStaff as $staff) {
            Notification::create([
                'user_id' => $staff->id,
                'type' => 'kitchen_order',
                'title' => $title,
                'message' => $message,
                'url' => $url,
                'is_read' => false,
            ]);
        }
        User::whereHas('role', fn ($q) => $q->where('slug', 'admin'))->each(fn ($admin) => Notification::create([
            'user_id' => $admin->id,
            'type' => 'kitchen_order',
            'title' => $title,
            'message' => $message,
            'url' => $url,
            'is_read' => false,
        ]));
    }

    protected function notifyBillingStaff(string $title, string $message, ?string $url = null): void
    {
        $billingStaff = User::whereHas('role', fn ($q) => $q->whereIn('slug', ['cashier', 'admin']))->get();
        foreach ($billingStaff as $staff) {
            Notification::create([
                'user_id' => $staff->id,
                'type' => 'billing_ready',
                'title' => $title,
                'message' => $message,
                'url' => $url,
                'is_read' => false,
            ]);
        }
    }
}