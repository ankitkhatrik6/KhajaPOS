@extends('layouts.app')

@section('title', 'Pending Bills - KhajaPOS')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Pending Bills</h1>
            <p class="text-sm text-slate-500">Orders served by the kitchen and waiting for payment. Collect amount and print the invoice.</p>
        </div>
        <div class="flex items-center gap-3">
            <div class="bg-emerald-50 border border-emerald-200 px-3 py-1.5 rounded-lg text-xs font-semibold text-emerald-800">
                Orders Ready: <span class="font-mono font-bold">{{ $orders->count() }}</span>
            </div>
        </div>
    </div>

    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <form method="GET" action="{{ route('billing.ready') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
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
                @if(request('search'))
                <a href="{{ route('billing.ready') }}" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg text-xs font-semibold">Reset</a>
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
                        <th class="py-3 px-4 text-right">Items</th>
                        <th class="py-3 px-4 text-right">Total</th>
                        <th class="py-3 px-4 text-center">Served At</th>
                        <th class="py-3 px-4 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($orders as $order)
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="py-3 px-4 font-mono font-bold text-slate-900">{{ $order->order_number }}</td>
                        <td class="py-3 px-4"><span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700">{{ $order->table_number ?: '—' }}</span></td>
                        <td class="py-3 px-4 font-medium text-slate-800">{{ $order->customer_name }}</td>
                        <td class="py-3 px-4 text-slate-500">{{ $order->waiter->name ?? '-' }}</td>
                        <td class="py-3 px-4 text-right font-mono text-slate-500">{{ $order->items->count() }} item{{ $order->items->count() !== 1 ? 's' : '' }}</td>
                        <td class="py-3 px-4 text-right font-mono font-bold text-sm text-slate-900">{{ format_npr($order->total) }}</td>
                        <td class="py-3 px-4 text-center text-slate-500 font-mono text-xs">{{ $order->served_at ? $order->served_at->setTimezone('Asia/Kathmandu')->format('h:i A') : '—' }}</td>
                        <td class="py-3 px-4 text-right whitespace-nowrap">
                            <button type="button" class="btn-bill px-3 py-2 rounded bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm transition flex items-center gap-2"
                                    data-order="{{ $order->id }}"
                                    data-total="{{ $order->total }}"
                                    data-number="{{ $order->order_number }}"
                                    data-table="{{ $order->table_number ?? '-' }}"
                                    data-waiter="{{ $order->waiter->name ?? '-' }}"
                                    data-customer="{{ $order->customer_name }}"
                                    data-items-count="{{ $order->items->count() }}">
                                <i data-lucide="credit-card" class="w-4 h-4"></i>
                                <span>Collect Payment</span>
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-12 text-center text-slate-400">
                            <i data-lucide="check-circle" class="w-10 h-10 mx-auto text-slate-300 mb-2"></i>
                            <p class="text-sm font-medium">No orders waiting for billing.</p>
                            <p class="text-[11px] text-slate-400 mt-0.5">Served orders from the kitchen will appear here.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($orders->hasPages())
        <div class="p-4 border-t border-slate-200 bg-slate-50">{{ $orders->links() }}</div>
        @endif
    </div>
</div>
<!-- Billing Modal -->
<div id="billing-modal" class="fixed inset-0 z-50 bg-black/60 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 text-center space-y-4">
        <div class="w-14 h-14 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center mx-auto">
            <i data-lucide="credit-card" class="w-8 h-8"></i>
        </div>
        <h3 id="modal-order-number" class="text-lg font-bold text-slate-900">Order #KDS-0001</h3>
        <p class="text-xs text-slate-500 mt-1" id="modal-order-details">Table — &bull; Customer — &bull; Waiter —</p>
        <p class="text-xs text-slate-500 mt-1" id="modal-order-total">Total: Rs. 0.00</p>

        <form id="form-billing" method="POST" action="" class="space-y-4">
            @csrf
            <input type="hidden" name="order_id" id="billing-order-id">

            <div class="text-left">
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-2">Payment Method</label>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" data-method="Cash" class="pay-method py-2 px-3 rounded-lg border text-xs font-bold transition bg-indigo-600 text-white border-indigo-600 shadow-sm">Cash</button>
                    <button type="button" data-method="Online" class="pay-method py-2 px-3 rounded-lg border text-xs font-bold transition bg-white text-slate-700 border-slate-200 hover:border-indigo-500">Online</button>
                </div>
                <input type="hidden" name="payment_method" id="billing-payment-method" value="Cash">
            </div>

            <div id="billing-ref-box" class="hidden text-left">
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Transaction Reference</label>
                <input type="text" name="transaction_reference" placeholder="Reference ID (optional)"
                       class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-1 focus:ring-indigo-500">
            </div>

            <div class="text-left mt-2">
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Cash Received (Rs.)</label>
                <input type="number" name="cash_received" id="billing-cash-received" placeholder="0.00"
                       class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-1 focus:ring-indigo-500">
                <p class="text-[10px] text-slate-500 mt-1">Change due will be calculated automatically.</p>
            </div>

            <div class="text-left mt-2">
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Notes (optional)</label>
                <textarea name="notes" rows="2" placeholder="Any billing notes..."
                          class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-1 focus:ring-indigo-500"></textarea>
            </div>

            <div class="pt-4 flex justify-end gap-2">
                <button type="button" id="close-billing-modal" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg">Cancel</button>
                <button type="submit" class="px-4 py-2 text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg shadow-sm">Collect Amount & Print Invoice</button>
            </div>
        </form>

        <!-- Change Due Display -->
        <div id="billing-change-due" class="hidden mt-4 p-3 rounded-lg bg-emerald-50 border border-emerald-200">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-emerald-800 uppercase">Change Due:</span>
                <span id="billing-change-amount" class="font-mono font-bold text-emerald-700 text-sm">Rs. 0.00</span>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    lucide.createIcons();

    let currentOrderId = null;
    let currentOrderTotal = 0;

    document.querySelectorAll('.btn-bill').forEach(btn => {
        btn.addEventListener('click', function() {
            currentOrderId = this.dataset.order;
            currentOrderTotal = parseFloat(this.dataset.total);
            const number = this.dataset.number;
            const table = this.dataset.table;
            const customer = this.dataset.customer;
            const waiter = this.dataset.waiter;
            const itemsCount = this.dataset.itemsCount;

            document.getElementById('modal-order-number').textContent = number;
            document.getElementById('modal-order-details').textContent = 'Table ' + table + ' &bull; ' + customer + ' &bull; Waiter: ' + waiter + ' (' + itemsCount + ' item' + (itemsCount !== 1 ? 's' : '') + ')';
            document.getElementById('modal-order-total').textContent = 'Total: Rs. ' + parseFloat(currentOrderTotal).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            document.getElementById('billing-order-id').value = currentOrderId;
            document.getElementById('billing-payment-method').value = 'Cash';
            document.getElementById('billing-cash-received').value = '';
            document.getElementById('billing-change-due').classList.add('hidden');

            document.querySelectorAll('.pay-method').forEach(b => {
                b.classList.remove('bg-indigo-600', 'text-white', 'border-indigo-600');
                b.classList.add('bg-white', 'text-slate-700', 'border-slate-200');
            });
            document.querySelector('.pay-method[data-method="Cash"]').classList.remove('bg-white', 'text-slate-700', 'border-slate-200');
            document.querySelector('.pay-method[data-method="Cash"]').classList.add('bg-indigo-600', 'text-white', 'border-indigo-600');

            document.getElementById('billing-ref-box').classList.add('hidden');
            document.getElementById('billing-modal').classList.remove('hidden');
            document.getElementById('form-billing').action = '{{ route('billing.checkout', '__ORDER_ID__') }}'.replace('__ORDER_ID__', currentOrderId);
        });
    });

    document.querySelectorAll('.pay-method').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.pay-method').forEach(b => {
                b.classList.remove('bg-indigo-600', 'text-white', 'border-indigo-600');
                b.classList.add('bg-white', 'text-slate-700', 'border-slate-200');
            });
            this.classList.remove('bg-white', 'text-slate-700', 'border-slate-200');
            this.classList.add('bg-indigo-600', 'text-white', 'border-indigo-600');
            document.getElementById('billing-payment-method').value = this.dataset.method;
            document.getElementById('billing-ref-box').classList.toggle('hidden', this.dataset.method !== 'Online');
            document.getElementById('billing-cash-received').value = '';
            document.getElementById('billing-change-due').classList.add('hidden');
        });
    });

    // Calculate change due when cash received changes
    document.getElementById('billing-cash-received').addEventListener('input', function() {
        const cashReceived = parseFloat(this.value) || 0;
        const changeDue = cashReceived - currentOrderTotal;
        const changeBox = document.getElementById('billing-change-due');
        const changeAmount = document.getElementById('billing-change-amount');

        if (cashReceived > 0) {
            changeBox.classList.remove('hidden');
            changeAmount.textContent = 'Rs. ' + Math.max(0, changeDue).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        } else {
            changeBox.classList.add('hidden');
        }
    });

    document.getElementById('close-billing-modal').addEventListener('click', function() {
        document.getElementById('billing-modal').classList.add('hidden');
    });

    document.getElementById('billing-modal').addEventListener('click', function(e) {
        if (e.target === this) this.classList.add('hidden');
    });
});
</script>
@endpush
@endsection