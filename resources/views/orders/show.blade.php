@extends('layouts.app')

@section('title', 'Order #{{ $order->order_number }} - KhajaPOS')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Order #{{ $order->order_number }}</h1>
            <p class="text-sm text-slate-500">Table {{ $order->table_number ?? '—' }} &bull; {{ $order->customer_name }} &bull; Waiter: {{ $order->waiter->name }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('orders.index') }}" class="px-3 py-2 text-xs font-medium text-slate-600 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 transition">Back to Orders</a>
            @if($order->status === 'served' && $order->isBillable() && auth()->user()->canBillOrders())
            <form action="{{ route('orders.bill', $order) }}" method="POST" class="inline" onclick="return confirmSweet('Send this order to billing?', 'Send to Billing?')">
                @csrf
                <button type="submit" class="px-3 py-2 text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg shadow-sm transition">Send to Billing</button>
            </form>
            @elseif($order->status === 'served')
            <span class="px-3 py-2 text-xs font-medium bg-slate-100 text-slate-600 rounded-lg">Awaiting Billing</span>
            @endif
            @if(auth()->user()->isWaiter() && $order->status === 'ready')
            <form action="{{ route('orders.serve', $order) }}" method="POST" class="inline" onclick="return confirmSweet('Mark this order as served?', 'Mark as Served?')">
                @csrf
                <button type="submit" class="px-3 py-2 text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg shadow-sm transition">Mark as Served</button>
            </form>
            @endif
            @if(in_array($order->status, ['pending', 'preparing']))
            <form action="{{ route('orders.cancel', $order) }}" method="POST" class="inline" onclick="return confirmSweet('Cancel this order?', 'Cancel Order?')">
                @csrf
                <button type="submit" class="px-3 py-2 text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white rounded-lg shadow-sm transition">Cancel Order</button>
            </form>
            @endif
        </div>
    </div>

    <!-- Order Status Card -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <div class="flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1 block">Order Status</span>
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-[11px] font-bold {{ $order->statusBadgeClass() }}">{{ $order->statusLabel() }}</span>
            </div>
            <div class="text-right">
                <div class="text-xs text-slate-500">Sent to Kitchen</div>
                <div class="text-sm font-mono font-bold text-slate-900">{{ $order->kitchen_notified_at ? $order->kitchen_notified_at->setTimezone('Asia/Kathmandu')->format('M d, h:i A') : '—' }}</div>
                @if($order->ready_at)
                <div class="text-xs text-slate-500 mt-1">Kitchen Ready</div>
                <div class="text-sm font-mono font-bold text-emerald-600">{{ $order->ready_at->setTimezone('Asia/Kathmandu')->format('M d, h:i A') }}</div>
                @endif
                @if($order->served_at)
                <div class="text-xs text-slate-500 mt-1">Served</div>
                <div class="text-sm font-mono font-bold text-indigo-600">{{ $order->served_at->setTimezone('Asia/Kathmandu')->format('M d, h:i A') }}</div>
                @endif
            </div>
        </div>
    </div>

    <!-- Kitchen Items -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-slate-200">
            <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                <i data-lucide="utensils" class="w-4 h-4 text-indigo-600"></i>
                Kitchen Items ({{ $order->items->count() }})
            </h2>
        </div>
        <div class="divide-y divide-slate-100">
            @foreach($order->items as $item)
            <div class="p-4 flex items-center justify-between">
                <div class="flex-1">
                    <div class="font-medium text-slate-900 text-sm">{{ $item->item_name }}</div>
                    <div class="text-xs text-slate-500 font-mono">{{ $item->unit }} &bull; Rs. {{ number_format($item->unit_price, 2) }} each</div>
                    @if($item->kitchen_note)
                    <div class="text-xs text-slate-400 mt-0.5 italic">Kitchen: {{ $item->kitchen_note }}</div>
                    @endif
                </div>
                <div class="text-right">
                    <div class="font-bold text-slate-900 text-sm">{{ $item->quantity }} x</div>
                    <div class="font-mono font-bold text-sm text-slate-900">Rs. {{ number_format($item->subtotal, 2) }}</div>
                </div>
            </div>
            @endforeach
        </div>
        <div class="p-4 border-t border-slate-200 bg-slate-50">
            <div class="flex items-center justify-between text-sm font-semibold text-slate-900">
                <span>Order Total</span>
                <span class="font-mono font-bold text-indigo-700">{{ format_npr($order->total) }}</span>
            </div>
        </div>
    </div>

    @if($order->sale)
    <!-- Billed Sale -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900 mb-3 flex items-center gap-2">
            <i data-lucide="file-text" class="w-4 h-4 text-emerald-600"></i>
            Billed Sale
        </h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <div class="text-xs text-slate-500 uppercase">Sale Number</div>
                <div class="font-mono font-bold text-slate-900">{{ $order->sale->sale_number }}</div>
            </div>
            <div>
                <div class="text-xs text-slate-500 uppercase">Payment</div>
                <div class="font-medium text-slate-800">{{ $order->sale->payment_method }} &bull; {{ $order->sale->payment_status }}</div>
            </div>
            <div>
                <div class="text-xs text-slate-500 uppercase">Total</div>
                <div class="font-mono font-bold text-slate-900">{{ format_npr($order->sale->total) }}</div>
            </div>
            <div>
                @if($order->sale->invoice)
                <a href="{{ route('invoices.show', $order->sale->invoice->id) }}" class="inline-flex items-center gap-2 px-3 py-2 text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg shadow-sm transition">
                    <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                    View Invoice
                </a>
                @endif
            </div>
        </div>
    </div>
    @endif

    @if(auth()->user()->isWaiter() && $order->waiter->notifications->count() > 0)
    <!-- Waiter Notifications -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900 mb-3 flex items-center gap-2">
            <i data-lucide="bell" class="w-4 h-4 text-amber-600"></i>
            Notifications
        </h2>
        <div class="divide-y divide-slate-100">
            @foreach($order->waiter->notifications as $notification)
            <div class="p-3 {{ $notification->is_read ? 'bg-slate-50' : 'bg-amber-50' }} rounded-lg text-xs">
                <div class="font-semibold text-slate-900">{{ $notification->title }}</div>
                <div class="text-slate-600 mt-0.5">{{ $notification->message }}</div>
                <div class="text-[10px] text-slate-400 mt-1">{{ $notification->created_at->setTimezone('Asia/Kathmandu')->format('M d, h:i A') }}</div>
            </div>
            @endforeach
        </div>
    </div>
    @endif
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    lucide.createIcons();
});
</script>
@endpush
@endsection
