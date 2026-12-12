@extends('layouts.app')

@section('title', 'Waiter Orders - KhajaPOS')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Waiter Orders</h1>
            <p class="text-sm text-slate-500">Take customer orders and send them to the kitchen. Track order status from preparation to billing.</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('orders.create') }}" class="inline-flex items-center gap-2 px-3.5 py-2 text-xs font-bold rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white shadow-sm transition">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Take New Order</span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Pending</div>
            <div class="text-2xl font-bold text-amber-600">{{ $orders->where('status', 'pending')->count() }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Preparing</div>
            <div class="text-2xl font-bold text-blue-600">{{ $orders->where('status', 'preparing')->count() }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Ready</div>
            <div class="text-2xl font-bold text-emerald-600">{{ $orders->where('status', 'ready')->count() }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Served (Ready to Bill)</div>
            <div class="text-2xl font-bold text-indigo-600">{{ $orders->where('status', 'served')->count() }}</div>
        </div>
    </div>
</div>
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <form method="GET" action="{{ route('orders.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Status</label>
                <select name="status" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-1 focus:ring-emerald-500">
                    <option value="">All Statuses</option>
                    @foreach($statuses as $status)
                    <option value="{{ $status }}" {{ request('status') === $status ? 'selected' : '' }}>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Search</label>
                <div class="relative">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Order #, customer, table..."
                           class="w-full pl-9 pr-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-1 focus:ring-emerald-500">
                </div>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-2 px-3 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold">Filter</button>
                @if(request()->hasAny(['status', 'search']))
                <a href="{{ route('orders.index') }}" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg text-xs font-semibold">Reset</a>
                @endif
            </div>
        </form>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 text-slate-700 font-semibold uppercase tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4">Order Number</th>
                        <th class="py-3 px-4">Table</th>
                        <th class="py-3 px-4">Customer</th>
                        <th class="py-3 px-4">Waiter</th>
                        <th class="py-3 px-4 text-right">Total</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-center">Kitchen</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($orders as $order)
                    <tr class="hover:bg-slate-50/70 transition {{ $order->status === 'ready' ? 'bg-emerald-50' : '' }} {{ $order->status === 'served' ? 'bg-indigo-50' : '' }}">
                        <td class="py-3 px-4 font-mono font-bold text-slate-900">
                            {{ $order->order_number }}
                        </td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700">
                                {{ $order->table_number ?: '—' }}
                            </span>
                        </td>
                        <td class="py-3 px-4 font-medium text-slate-800">
                            {{ $order->customer_name }}
                        </td>
                        <td class="py-3 px-4 text-slate-500">
                            {{ $order->waiter->name ?? '-' }}
                        </td>
                        <td class="py-3 px-4 text-right font-mono font-bold text-sm text-slate-900">
                            {{ format_npr($order->total) }}
                        </td>
                        <td class="py-3 px-4 text-center">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $order->statusBadgeClass() }}">
                                {{ $order->statusLabel() }}
                            </span>
                        </td>
                        <td class="py-3 px-4 text-center">
                            @if($order->kitchen_notified_at)
                            <span class="text-xs text-slate-500 font-mono">
                                {{ $order->kitchen_notified_at->setTimezone('Asia/Kathmandu')->format('h:i A') }}
                            </span>
                            @else
                            <span class="text-xs text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-right whitespace-nowrap">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('orders.show', $order->id) }}" class="px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px]">
                                    Details
                                </a>
                                @if($order->status === 'served' && $order->isBillable() && auth()->user()->canBillOrders())
                                <form action="{{ route('orders.bill', $order) }}" method="POST" class="inline" onclick="return confirmSweet('Send this order to billing?', 'Send to Billing?')">
                                    @csrf
                                    <button type="submit" class="px-2 py-1 rounded bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-[11px] shadow-sm">
                                        Send to Billing
                                    </button>
                                </form>
                                @elseif($order->status === 'served')
                                <span class="px-2 py-1 rounded bg-slate-200 text-slate-600 font-semibold text-[11px]">Awaiting Billing</span>
                                @endif
                                @if($order->status === 'pending' || $order->status === 'preparing')
                                <form action="{{ route('orders.cancel', $order) }}" method="POST" class="inline" onclick="return confirmSweet('Cancel this order?', 'Cancel Order?')">
                                    @csrf
                                    <button type="submit" class="px-2 py-1 rounded bg-rose-600 hover:bg-rose-700 text-white font-semibold text-[11px] shadow-sm">
                                        Cancel
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="py-12 text-center text-slate-400">
                            <i data-lucide="menu" class="w-10 h-10 mx-auto text-slate-300 mb-2"></i>
                            <p class="text-sm font-medium">No orders found.</p>
                            <p class="text-[11px] text-slate-400 mt-0.5">Start by taking a new order from a customer.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($orders->hasPages())
        <div class="p-4 border-t border-slate-200 bg-slate-50">
            {{ $orders->links() }}
        </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    lucide.createIcons();
});
</script>
@endpush
@endsection