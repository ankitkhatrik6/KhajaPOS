@extends('layouts.app')

@section('title', 'Take New Order - KhajaPOS')

@section('content')
<div class="lg:h-[calc(100vh-6.5rem)] overflow-y-auto flex flex-col lg:flex-row gap-4">
    <div class="flex-1 min-h-[65vh] lg:min-h-0 flex flex-col bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-3 sm:p-4 border-b border-slate-200 bg-slate-50/70 space-y-3">
            <div class="flex items-center gap-3">
                <div class="relative flex-1">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                    <input type="text" id="order-search" placeholder="Search menu by name or SKU..."
                           class="w-full pl-9 pr-4 py-2 bg-white border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                </div>
            </div>
            <div class="flex items-center gap-1.5 overflow-x-auto pb-1 text-xs no-scrollbar" id="category-pills">
                <button type="button" data-cat="all" class="cat-pill active px-3 py-1.5 rounded-full font-semibold bg-emerald-600 text-white shadow-sm transition whitespace-nowrap">All Menu Items</button>
                @foreach($categories as $category)
                <button type="button" data-cat="{{ $category->id }}" class="cat-pill px-3 py-1.5 rounded-full font-medium bg-white text-slate-600 border border-slate-200 hover:bg-slate-100 transition whitespace-nowrap">{{ $category->name }}</button>
                @endforeach
            </div>
        </div>
        <div class="flex-1 overflow-y-auto p-3 sm:p-4">
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-3 xl:grid-cols-4 gap-3" id="products-grid">
                @foreach($items as $item)
                <div class="product-card bg-white rounded-xl border border-slate-200 p-3 hover:border-emerald-400 hover:shadow-md transition-all flex flex-col justify-between cursor-pointer select-none group"
                     data-id="{{ $item->id }}" data-name="{{ $item->name }}" data-price="{{ (float)$item->price }}"
                     data-unit="{{ $item->unit }}" data-category="{{ $item->category_id }}" data-sku="{{ $item->sku }}">
                    <div>
                        <div class="flex items-center justify-between gap-1 mb-1.5">
                            <span class="text-[10px] font-semibold text-slate-400 uppercase truncate">{{ $item->category->name ?? 'Menu' }}</span>
                        </div>
                        <h3 class="text-sm font-bold text-slate-900 leading-snug group-hover:text-emerald-700 transition line-clamp-2">{{ $item->name }}</h3>
                        <p class="text-[11px] text-slate-400 font-mono mt-0.5">{{ $item->sku }}</p>
                    </div>
                    <div class="mt-3 pt-2 border-t border-slate-100 flex items-center justify-between">
                        <span class="text-sm font-extrabold text-slate-900 font-mono">{{ format_npr($item->price) }}</span>
                        <button type="button" class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-600 hover:text-white flex items-center justify-center transition">
                            <i data-lucide="plus" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>
                @endforeach
            </div>
            <div id="no-products-found" class="hidden py-16 text-center text-slate-400">
                <i data-lucide="package-x" class="w-10 h-10 mx-auto text-slate-300 mb-2"></i>
                <p class="text-sm font-medium">No menu items match your search filter.</p>
            </div>
        </div>
    </div>
    <div class="w-full lg:w-96 xl:w-[420px] lg:h-full max-h-full flex flex-col bg-white rounded-xl border border-slate-200 shadow-sm overflow-y-auto flex-shrink-0">
        <div class="p-3.5 border-b border-indigo-200 bg-indigo-600 text-white flex items-center justify-between">
            <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded bg-white/20 flex items-center justify-center text-white"><i data-lucide="clipboard-list" class="w-4 h-4"></i></div>
                <div>
                    <h2 class="text-sm font-bold text-white">Kitchen Order</h2>
                    <p class="text-[10px] text-indigo-100">Waiter: {{ auth()->user()->name }}</p>
                </div>
            </div>
            <button type="button" id="clear-order-btn" class="text-xs text-indigo-100 hover:text-rose-300 flex items-center gap-1">
                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i><span>Clear</span>
            </button>
        </div>
        <div class="p-3 border-b border-slate-100 bg-slate-50/80">
            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Table Number</label>
            <input type="text" id="order-table" placeholder="e.g. Table 5"
                   class="w-full px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>
        <div class="p-3 border-b border-slate-100 bg-slate-50/80">
            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Customer Name</label>
            <input type="text" id="order-customer" value="Walk-in Customer"
                   class="w-full px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>
        <div class="p-3 border-b border-slate-100 bg-slate-50/80">
            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Customer Notes / Special Instructions</label>
            <textarea id="order-notes" rows="2" placeholder="e.g. No onions, extra spicy..."
                      class="w-full px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
        </div>
        <div class="flex-1 p-3 divide-y divide-slate-100" id="order-items-container">
            <div id="order-empty-placeholder" class="py-12 text-center text-slate-400">
                <i data-lucide="clipboard-list" class="w-10 h-10 mx-auto text-slate-300 mb-2"></i>
                <p class="text-xs font-medium">Order is empty</p>
                <p class="text-[11px] text-slate-400 mt-0.5">Click menu items to add them to the kitchen order</p>
            </div>
        </div>
        <div class="p-3.5 border-t border-slate-200 bg-slate-50 space-y-3">
            <div class="space-y-1.5 text-xs text-slate-600">
                <div class="flex items-center justify-between"><span>Subtotal</span><span id="order-subtotal" class="font-mono font-semibold text-slate-900">Rs. 0.00</span></div>
                <div class="flex items-center justify-between"><span>VAT ({{ (float) \App\Models\RestaurantSetting::get('tax_percentage', 13.00) }}%)</span><span id="order-tax" class="font-mono text-slate-700">Rs. 0.00</span></div>
                <div class="pt-2 border-t border-slate-200 flex items-center justify-between text-sm font-extrabold text-slate-900"><span>Order Total</span><span id="order-total" class="text-lg font-extrabold text-indigo-700 font-mono">Rs. 0.00</span></div>
            </div>
            <button type="button" id="send-to-kitchen-btn" disabled class="w-full py-3 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-50 disabled:cursor-not-allowed text-white font-bold text-sm shadow-md transition flex items-center justify-center gap-2"><i data-lucide="send" class="w-5 h-5"></i><span>Send Order to Kitchen</span></button>
        </div>
    </div>
</div>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const TAX_RATE = {{ (float) \App\Models\RestaurantSetting::get('tax_percentage', 13.00) }};
    let order = [];
    const itemsContainer = document.getElementById('order-items-container');
    const emptyPlaceholder = document.getElementById('order-empty-placeholder');
    const subtotalEl = document.getElementById('order-subtotal');
    const taxEl = document.getElementById('order-tax');
    const totalEl = document.getElementById('order-total');
    const sendBtn = document.getElementById('send-to-kitchen-btn');
    const tableInput = document.getElementById('order-table');
    const customerInput = document.getElementById('order-customer');
    const notesInput = document.getElementById('order-notes');

    document.querySelectorAll('.product-card').forEach(card => {
        card.addEventListener('click', function() {
            const id = parseInt(this.dataset.id);
            const name = this.dataset.name;
            const price = parseFloat(this.dataset.price);
            const unit = this.dataset.unit;
            const existingIndex = order.findIndex(item => item.id === id);
            if (existingIndex > -1) {
                order[existingIndex].quantity += 1;
            } else {
                order.push({ id, name, price, unit, quantity: 1 });
            }
            renderOrder();
        });
    });

    function renderOrder() {
        if (order.length === 0) {
            itemsContainer.innerHTML = '';
            itemsContainer.appendChild(emptyPlaceholder);
            emptyPlaceholder.classList.remove('hidden');
            sendBtn.disabled = true;
            updateTotals(0, 0, 0);
            return;
        }
        emptyPlaceholder.classList.add('hidden');
        itemsContainer.innerHTML = '';
        let subtotal = 0;
        order.forEach((item, index) => {
            const lineSubtotal = item.price * item.quantity;
            subtotal += lineSubtotal;
            const row = document.createElement('div');
            row.className = 'py-2.5 flex items-center justify-between gap-2';
            row.innerHTML = `<div class="flex-1 min-w-0"><h4 class="text-xs font-bold text-slate-900 truncate">${item.name}</h4><div class="text-[11px] text-slate-500 font-mono">Rs. ${item.price.toFixed(2)} / ${item.unit}</div></div><div class="flex items-center gap-1.5"><button type="button" class="btn-qty-dec w-6 h-6 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center font-bold text-xs" data-index="${index}">-</button><span class="w-7 text-center font-bold font-mono text-xs">${item.quantity}</span><button type="button" class="btn-qty-inc w-6 h-6 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center font-bold text-xs" data-index="${index}">+</button></div><div class="text-right w-20"><span class="font-mono font-bold text-xs text-slate-900">Rs. ${lineSubtotal.toFixed(2)}</span><button type="button" class="btn-item-remove block ml-auto mt-0.5 text-slate-400 hover:text-rose-600 text-[10px]" data-index="${index}">Remove</button></div>`;
            itemsContainer.appendChild(row);
        });
        document.querySelectorAll('.btn-qty-dec').forEach(b => { b.addEventListener('click', function(e) { e.stopPropagation(); const idx = parseInt(this.dataset.index); if (order[idx].quantity > 1) order[idx].quantity -= 1; else order.splice(idx, 1); renderOrder(); }); });
        document.querySelectorAll('.btn-qty-inc').forEach(b => { b.addEventListener('click', function(e) { e.stopPropagation(); const idx = parseInt(this.dataset.index); order[idx].quantity += 1; renderOrder(); }); });
        document.querySelectorAll('.btn-item-remove').forEach(b => { b.addEventListener('click', function(e) { e.stopPropagation(); const idx = parseInt(this.dataset.index); order.splice(idx, 1); renderOrder(); }); });
        const taxable = Math.max(0, subtotal);
        const tax = (taxable * TAX_RATE) / 100;
        const grandTotal = taxable + tax;
        updateTotals(subtotal, tax, grandTotal);
        sendBtn.disabled = false;
    }

    function updateTotals(subtotal, tax, total) {
        subtotalEl.textContent = 'Rs. ' + subtotal.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        taxEl.textContent = 'Rs. ' + tax.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        totalEl.textContent = 'Rs. ' + total.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    }

    document.getElementById('clear-order-btn').addEventListener('click', async function() {
        if (order.length > 0 && await confirmSweet('Are you sure you want to clear the current order?', 'Clear Order?')) {
            order = [];
            renderOrder();
        }
    });

    document.querySelectorAll('.cat-pill').forEach(pill => {
        pill.addEventListener('click', function() {
            document.querySelectorAll('.cat-pill').forEach(p => { p.classList.remove('active', 'bg-emerald-600', 'text-white'); p.classList.add('bg-white', 'text-slate-600'); });
            this.classList.add('active', 'bg-emerald-600', 'text-white'); this.classList.remove('bg-white', 'text-slate-600');
            filterProducts();
        });
    });

    const searchInput = document.getElementById('order-search');
    searchInput.addEventListener('input', filterProducts);
    function filterProducts() {
        const query = searchInput.value.toLowerCase().trim();
        const activeCat = document.querySelector('.cat-pill.active').dataset.cat;
        let visible = 0;
        document.querySelectorAll('.product-card').forEach(card => {
            const name = card.dataset.name.toLowerCase();
            const sku = card.dataset.sku.toLowerCase();
            const catId = card.dataset.category;
            const match = (query === '' || name.includes(query) || sku.includes(query)) && (activeCat === 'all' || catId === activeCat);
            card.classList.toggle('hidden', !match);
            if (match) visible++;
        });
        document.getElementById('no-products-found').classList.toggle('hidden', visible > 0);
    }

    sendBtn.addEventListener('click', function() {
        if (order.length === 0) return;
        const payload = {
            items: order.map(i => ({ item_id: i.id, quantity: i.quantity })),
            table_number: tableInput.value.trim(),
            customer_name: customerInput.value.trim() || 'Walk-in Customer',
            customer_notes: notesInput.value.trim(),
        };
        sendBtn.disabled = true;
        sendBtn.innerHTML = '<i class="animate-spin w-5 h-5"></i> Sending...';
        fetch('{{ route("orders.store") }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'), 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(payload)
        })
        .then(async r => { const d = await r.json(); if (!r.ok) throw new Error(d.error || 'Failed to send order.'); return d; })
        .then(() => {
            order = []; renderOrder(); tableInput.value = ''; customerInput.value = 'Walk-in Customer'; notesInput.value = '';
            window.location.href = '{{ route('orders.index') }}';
        })
        .catch(err => { alert('Error: ' + err.message); sendBtn.disabled = false; sendBtn.innerHTML = '<i data-lucide="send" class="w-5 h-5"></i><span>Send Order to Kitchen</span>'; lucide.createIcons(); });
    });
    lucide.createIcons();
});
</script>
@endpush
@endsection