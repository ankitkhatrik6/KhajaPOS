@extends('layouts.app')

@section('title', 'Kitchen Display - KhajaPOS')

@push('styles')
<style>
    .order-card-enter {
        animation: slideIn 0.4s ease-out;
    }
    @keyframes slideIn {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>
@endpush

@section('content')
<!-- Audio element for notification sound -->
<audio id="orderSound" src="https://actions.google.com/sounds/v1/alarms/beep_short.ogg" preload="auto"></audio>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Kitchen Display</h1>
            <p class="text-sm text-slate-500">Live kitchen orders. Mark as preparing and ready to notify waiters.</p>
        </div>
        <div class="flex items-center gap-4">
            <div class="flex items-center gap-2 px-3 py-2 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 shadow-sm">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                <span class="font-semibold text-sm">KDS Live</span>
            </div>
            <div class="text-right hidden sm:block">
                <div class="text-xs text-slate-500 uppercase tracking-wider">Last Updated</div>
                <div class="text-sm font-mono font-bold text-slate-900" id="last-updated">{{ now()->setTimezone('Asia/Kathmandu')->format('h:i:s A') }}</div>
            </div>
        </div>
    </div>

    <!-- Kitchen Stats -->
    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm text-center">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1 flex items-center justify-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                Pending
            </div>
            <div class="text-3xl font-bold text-amber-600" id="stat-pending">0</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm text-center">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1 flex items-center justify-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                Preparing
            </div>
            <div class="text-3xl font-bold text-blue-600" id="stat-preparing">0</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm text-center">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1 flex items-center justify-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                Ready
            </div>
            <div class="text-3xl font-bold text-emerald-600" id="stat-ready">0</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm text-center">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1 flex items-center justify-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                Total Active
            </div>
            <div class="text-3xl font-bold text-indigo-600" id="stat-total">0</div>
        </div>
    </div>

    <!-- Filter Tabs -->
    <div class="flex gap-1 overflow-x-auto pb-2 no-scrollbar">
        <a href="{{ route('kitchen.index', ['filter' => 'pending']) }}" class="px-4 py-2 text-xs font-medium rounded-lg text-slate-600 hover:bg-slate-100 {{ request('filter', 'pending') === 'pending' ? 'bg-emerald-600 text-white shadow-sm' : '' }}">Pending</a>
        <a href="{{ route('kitchen.index', ['filter' => 'preparing']) }}" class="px-4 py-2 text-xs font-medium rounded-lg text-slate-600 hover:bg-slate-100 {{ request('filter') === 'preparing' ? 'bg-blue-600 text-white shadow-sm' : '' }}">Preparing</a>
        <a href="{{ route('kitchen.index', ['filter' => 'ready']) }}" class="px-4 py-2 text-xs font-medium rounded-lg text-slate-600 hover:bg-slate-100 {{ request('filter') === 'ready' ? 'bg-emerald-600 text-white shadow-sm' : '' }}">Ready</a>
        <a href="{{ route('kitchen.index', ['filter' => 'all']) }}" class="px-4 py-2 text-xs font-medium rounded-lg text-slate-600 hover:bg-slate-100 {{ request('filter') === 'all' ? 'bg-indigo-600 text-white shadow-sm' : '' }}">All Active</a>
    </div>

    <!-- Orders Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-5">
        @forelse($orders as $order)
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm order-card" data-order="{{ $order->id }}" data-status="{{ $order->status }}">
            <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="text-sm font-bold text-slate-900">{{ $order->order_number }}</h3>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $order->statusBadgeClass() }}">{{ $order->statusLabel() }}</span>
                    </div>
                    <p class="text-[11px] text-slate-500 font-mono">{{ $order->table_number ? 'Table ' . $order->table_number : 'Walk-in' }} &bull; {{ $order->waiter->name }}</p>
                </div>
                <div class="text-right">
                    <div class="text-xs text-slate-500 font-mono">{{ $order->kitchen_notified_at ? $order->kitchen_notified_at->setTimezone('Asia/Kathmandu')->format('h:i A') : '—' }}</div>
                </div>
            </div>

            <div class="p-4 divide-y divide-slate-50/60">
                @foreach($order->items as $item)
                <div class="p-3 flex items-start justify-between group">
                    <div class="flex-1">
                        <div class="text-sm font-medium text-slate-900">{{ $item->item_name }}</div>
                        <div class="text-xs text-slate-500 font-mono">{{ $item->quantity }} x {{ $item->unit }} &bull; Rs. {{ number_format($item->unit_price, 2) }} each</div>
                        @if($item->kitchen_note)
                        <div class="text-[10px] text-amber-600 italic mt-0.5 mt-1">Kitchen note: {{ $item->kitchen_note }}</div>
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
                <form method="POST" action="{{ route('kitchen.prepare', $order) }}" class="inline" onclick="return confirmSweet('Start preparing this order?', 'Prepare Order?')">
                    @csrf
                    <button type="submit" class="w-full py-3 px-4 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition flex items-center justify-center gap-2 group">
                        <i data-lucide="play" class="w-4 h-4"></i>
                        <span>Start Preparing</span>
                    </button>
                </form>
                @elseif($order->status === 'preparing')
                <form method="POST" action="{{ route('kitchen.ready', $order) }}" class="inline" onclick="return confirmSweet('Mark this order as ready?', 'Mark Ready?')">
                    @csrf
                    <button type="submit" class="w-full py-3 px-4 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition flex items-center justify-center gap-2 group">
                        <i data-lucide="check-circle" class="w-4 h-4"></i>
                        <span>Mark Ready</span>
                    </button>
                </form>
                @elseif($order->status === 'ready')
                <span class="w-full py-3 px-4 rounded-lg bg-emerald-100 text-emerald-800 text-xs font-bold text-center border border-emerald-200 shadow-sm">Ready for Waiter</span>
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

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    lucide.createIcons();

    // Audio notification for new orders
    const orderSound = new Audio('https://actions.google.com/sounds/v1/alarms/beep_short.ogg');
    let lastPendingCount = 0;

    function playOrderSound() {
        try {
            orderSound.currentTime = 0;
            const playPromise = orderSound.play();
            if (playPromise !== undefined) {
                playPromise.catch(err => console.log('Sound autoplay blocked:', err));
            }
        } catch (err) {
            console.log('Sound error:', err);
        }
    }

    // Refresh orders every 3 seconds for real-time updates
    async function refreshOrders() {
        try {
            const res = await fetch('{{ route('kitchen.stats') }}');
            const data = await res.json();

            document.getElementById('stat-pending').textContent = data.pending;
            document.getElementById('stat-preparing').textContent = data.preparing;
            document.getElementById('stat-ready').textContent = data.ready;
            document.getElementById('stat-total').textContent = data.total_active;
            document.getElementById('last-updated').textContent = new Date().toLocaleTimeString('en-NP', { timeZone: 'Asia/Kathmandu', hour12: true });

            // Play sound if new pending orders
            if (data.pending > lastPendingCount && lastPendingCount > 0) {
                playOrderSound();
            }
            lastPendingCount = data.pending;

            // Auto-refresh page if new orders appear
            if (data.pending > 0) {
                document.getElementById('live-indicator').classList.add('text-emerald-600', 'font-bold');
            }
        } catch (err) {
            console.error('Stats refresh failed:', err);
        }
    }

    setInterval(refreshOrders, 3000);
    refreshOrders();
});
</script>
@endpush
@endsection
