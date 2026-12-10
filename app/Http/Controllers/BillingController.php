<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\KitchenOrder;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BillingController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        if (!$user->canBillOrders()) {
            return redirect()->back()->with('error', 'You do not have access to billing.');
        }

        $query = KitchenOrder::with(['waiter', 'items.menuItem'])->where('status', 'served')->whereNull('sale_id')->latest();

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('order_number', 'like', "%{$request->search}%")
                    ->orWhere('customer_name', 'like', "%{$request->search}%")
                    ->orWhere('table_number', 'like', "%{$request->search}%");
            });
        }

        $orders = $query->paginate(15)->withQueryString();

        return view('billing.ready', compact('orders', 'user'));
    }

    public function checkout(Request $request, KitchenOrder $order)
    {
        $user = Auth::user();

        if (!$user->canBillOrders()) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['error' => 'Unauthorized.'], 403);
            }
            return back()->with('error', 'You do not have access to billing.');
        }

        if (!$order->isBillable()) {
            $message = 'This order is not ready for billing.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['error' => $message], 422);
            }
            return back()->with('error', $message);
        }

        $request->validate([
            'payment_method' => ['required', 'in:Cash,Online'],
            'transaction_reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
            'cash_received' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $sale = DB::transaction(function () use ($order, $request, $user) {
                $saleNumber = $this->generateSaleNumber();

                $sale = Sale::create([
                    'sale_number' => $saleNumber,
                    'user_id' => $user->id,
                    'customer_name' => $order->customer_name,
                    'subtotal' => $order->subtotal,
                    'discount' => 0.00,
                    'tax' => $order->tax,
                    'total' => $order->total,
                    'cost' => 0.00,
                    'profit' => $order->total,
                    'payment_method' => $request->payment_method,
                    'payment_status' => 'Paid',
                    'notes' => trim($request->notes ?? '') . ($order->customer_notes ? " | Kitchen notes: {$order->customer_notes}" : ''),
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

                $invoice = \App\Models\Invoice::create([
                    'invoice_number' => $this->generateInvoiceNumber(),
                    'sale_id' => $sale->id,
                    'subtotal' => $sale->subtotal,
                    'discount' => $sale->discount,
                    'tax' => $sale->tax,
                    'grand_total' => $sale->total,
                    'payment_method' => $sale->payment_method,
                    'payment_status' => $sale->payment_status,
                    'cashier_name' => $user->name,
                    'customer_name' => $sale->customer_name,
                    'restaurant_name' => \App\Models\RestaurantSetting::get('restaurant_name', 'Himalayan Flavors Cafe & Restaurant'),
                    'restaurant_address' => \App\Models\RestaurantSetting::get('address', 'Thamel Marg - 29, Kathmandu, Nepal'),
                    'restaurant_phone' => \App\Models\RestaurantSetting::get('phone', '+977-1-4412345'),
                    'restaurant_pan' => \App\Models\RestaurantSetting::get('pan_number', '601234567'),
                    'restaurant_vat' => \App\Models\RestaurantSetting::get('vat_number', '13% VAT Registered'),
                    'invoice_footer' => \App\Models\RestaurantSetting::get('invoice_footer', 'Thank you for dining with us! Visit again. धन्‍यवाद!'),
                ]);

                Payment::create([
                    'sale_id' => $sale->id,
                    'invoice_id' => $invoice->id,
                    'payment_method' => $request->payment_method,
                    'amount' => $sale->total,
                    'cash_received' => $request->cash_received ?? null,
                    'status' => 'Success',
                    'transaction_reference' => $request->transaction_reference,
                    'user_id' => $user->id,
                ]);

                $order->update(['status' => 'billed', 'sale_id' => $sale->id]);

                return $sale->load(['items.menuItem', 'invoice', 'payments']);
            });

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'invoice_id' => $sale->invoice->id,
                    'invoice_number' => $sale->invoice->invoice_number,
                    'print_url' => route('invoices.receipt', $sale->invoice->id) . '?autoprint=1',
                    'redirect_url' => route('invoices.show', $sale->invoice->id),
                ]);
            }

            return redirect()->route('invoices.show', $sale->invoice->id)
                ->with('success', "Order {$order->order_number} billed. Invoice {$sale->invoice->invoice_number} printed.");
        } catch (Exception $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'error' => $e->getMessage()], 422);
            }
            return back()->with('error', 'Billing failed: ' . $e->getMessage())->withInput();
        }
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

    protected function generateInvoiceNumber(): string
    {
        $prefix = 'INV-'.date('Ymd').'-';
        $maxSeq = 0;
        foreach (Invoice::select(['invoice_number'])->where('invoice_number', 'like', $prefix.'%')->get() as $row) {
            $seq = (int) Str::after($row->invoice_number, $prefix);
            if ($seq > $maxSeq) {
                $maxSeq = $seq;
            }
        }
        return sprintf('%s%04d', $prefix, $maxSeq + 1);
    }
}