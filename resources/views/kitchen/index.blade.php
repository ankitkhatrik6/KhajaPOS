@extends('layouts.app')

@section('title', 'Kitchen Display - KhajaPOS')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Kitchen Display</h1>
            <p class="text-sm text-slate-500">Live kitchen orders. Mark items as preparing and ready to notify waiters.</p>
        </div>
        <div class="flex items-center gap-3">
            <div class="flex items-center gap-2 px-3 py-2 rounded-lg bg-slate-100 text-xs font-semibold text-slate-700 border border-slate-200">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                <span id="live-indicator">Live</span>
            </div>
            <div class="text-right hidden sm:block">
                <div class="text-xs text-slate-500">Last Updated</div>
                <div class="text-sm font-mono font-bold text-slate-900" id="last-updated">{{ now()->setTimezone('Asia/Kathmandu')->format('h:i:s A') }}</div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Pending</div>
            <div class="text-3xl font-bold text-amber-600" id="stat-pending">0</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Preparing</div>
            <div class="text-3xl font-bold text-blue-600" id="stat-preparing">0</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Ready</div>
            <div class="text-3xl font-bold text-emerald-600" id="stat-ready">0</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Total Active</div>
            <div class="text-3xl font-bold text-indigo-600" id="stat-total">0</div>
        </div>
    </div>

    <div class="flex gap-1">
    <div class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-4">
        @forelse($orders as $order)
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden order-card" data-order="{{ $order->id }}" data-status="{{ $order->status }}">
            <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">{{ $order->order_number }}</h3>
                    <p class="text-[11px] text-slate-500 font-mono">{{ $order->table_number ? 'Table ' . $order->table_number : 'Walk-in' }} &bull; {{ $order->waiter->name }}</p>
                </div>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $order->statusBadgeClass() }}">{{ $order->statusLabel() }}</span>
            </div>

            <div class="p-4 divide-y divide-slate-50/60">
                @foreach($order->items as $item)
                <div class="p-3 flex items-center justify-between group">
                    <div class="flex-1">
                        <div class="text-sm font-medium text-slate-900">{{ $item->item_name }}</div>
                        <div class="text-xs text-slate-500">{{ $item->quantity }} x {{ $item->unit }}</div>
                        @if($item->kitchen_note)
                        <div class="text-[10px] text-amber-600 italic mt-0.5">{{ $item->kitchen_note }}</div>
                        @endif
                    </div>
                    <div class="text-right">
                        <div class="font-mono font-bold text-sm text-slate-900">Rs. {{ number_format($item->subtotal, 2) }}</div>
                    </div>
                </div>
                @endforeach
            </div>

            <div class="p-4 border-t border-slate-100 bg-slate-50">
                @if($order->status === 'pending')
                <form method="POST" action="{{ route('kitchen.prepare', $order) }}" class="inline" onsubmit="return confirm('Start preparing this order?')">
                    @csrf
                    <button type="submit" class="w-full py-2 px-4 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition flex items-center justify-center gap-2">
                        <i data-lucide="play" class="w-4 h-4"></i>
                        <span>Start Preparing</span>
                    </button>
                </form>
                @elseif($order->status === 'preparing')
                <form method="POST" action="{{ route('kitchen.ready', $order) }}" class="inline" onsubmit="return confirm('Mark this order as ready?')">
                    @csrf
                    <button type="submit" class="w-full py-2 px-4 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition flex items-center justify-center gap-2">
                        <i data-lucide="check-circle" class="w-4 h-4"></i>
                        <span>Mark Ready</span>
                    </button>
                </form>
                @elseif($order->status === 'ready')
                <span class="w-full py-2 px-4 rounded-lg bg-emerald-100 text-emerald-800 text-xs font-bold text-center border border-emerald-200">Ready for Waiter</span>
                @endif
            </div>
        </div>
        @empty
        <div class="col-span-full py-20 text-center text-slate-400">
            <i data-lucide="clock" class="w-12 h-12 mx-auto text-slate-300 mb-3"></i>
            <p class="text-sm font-medium">No active kitchen orders.</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Orders sent by waiters will appear here.</p>
        </div>
        @endforelse
    </div>

    @if($orders->hasPages())
    <div class="p-4 border-t border-slate-200 bg-slate-50">
        {{ $orders->links() }}
    </div>
    @endif
</div>
        <a href="{{ route('kitchen.index', ['filter' => 'pending']) }}" class="px-4 py-2 text-xs font-medium rounded-lg {{ request('filter', 'pending') === 'pending' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">Pending</a>
        <a href="{{ route('kitchen.index', ['filter' => 'preparing']) }}" class="px-4 py-2 text-xs font-medium rounded-lg {{ request('filter') === 'preparing' ? 'bg-blue-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">Preparing</a>
        <a href="{{ route('kitchen.index', ['filter' => 'ready']) }}" class="px-4 py-2 text-xs font-medium rounded-lg {{ request('filter') === 'ready' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">Ready</a>
        <a href="{{ route('kitchen.index', ['filter' => 'all']) }}" class="px-4 py-2 text-xs font-medium rounded-lg {{ request('filter') === 'all' ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">All Active</a>
    </div>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    lucide.createIcons();

    function refreshStats() {
        fetch('{{ route('kitchen.stats') }}')
            .then(r => r.json())
            .then(data => {
                document.getElementById('stat-pending').textContent = data.pending;
                document.getElementById('stat-preparing').textContent = data.preparing;
                document.getElementById('stat-ready').textContent = data.ready;
                document.getElementById('stat-total').textContent = data.total_active;
                document.getElementById('last-updated').textContent = new Date().toLocaleTimeString('en-NP', { timeZone: 'Asia/Kathmandu', hour12: true });
            })
            .catch(() => {});
    }
    setInterval(refreshStats, 10000);
    refreshStats();
});
</script>
@endpush
@endsection