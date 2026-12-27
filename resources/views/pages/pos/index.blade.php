@extends('layouts.app')

@section('title', 'Point of Sale - Liquor Management System')

@section('page-title', 'Point of Sale')
@section('page-subtitle', 'Process customer sales')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Left: Product Browser -->
    <div class="lg:col-span-2">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 p-6">
            <div class="mb-4 relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i class="fas fa-search text-gray-400"></i>
                </div>
                <input type="text" id="product-search" placeholder="Search products by name, SKU, or barcode..." 
                       class="w-full pl-10 pr-4 py-3 rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500 transition-all"
                       autofocus>
            </div>

            <!-- Products Container -->
            <div id="products-container" class="grid grid-cols-1 sm:grid-cols-2 gap-4 overflow-y-auto p-2" style="max-height: 60vh">
                @php
                    $looks = [
                        'whisk' => ['#b45309', 'fa-glass-whiskey'], 'vodka' => ['#0369a1', 'fa-cocktail'], 'wine' => ['#9f1239', 'fa-wine-glass-alt'],
                        'beer' => ['#a16207', 'fa-beer'], 'rum' => ['#c2410c', 'fa-wine-bottle'], 'gin' => ['#0f766e', 'fa-glass-martini-alt'],
                        'brandy' => ['#7c2d12', 'fa-wine-bottle'], 'tequila' => ['#4d7c0f', 'fa-lemon'], 'soft' => ['#be185d', 'fa-glass-whiskey'], 'non-alcoholic' => ['#be185d', 'fa-glass-whiskey'],
                    ];
                @endphp
                @foreach($products as $product)
                    @php
                        [$tone, $icon] = collect($looks)->first(fn ($look, $word) => str_starts_with(strtolower($product->category->name ?? ''), $word), ['#5b21b6', 'fa-wine-bottle']);
                    @endphp
                    <div style="--tone: {{ $tone }}" class="product-card rounded-lg p-4 hover:shadow-md transition {{ $product->stock_quantity <= 0 ? 'opacity-50 bg-gray-100 dark:bg-gray-700' : '' }}"
                         data-id="{{ $product->id }}"
                         data-name="{{ strtolower($product->name) }}"
                         data-sku="{{ strtolower($product->sku ?? '') }}"
                         data-price="{{ $product->price }}"
                         data-stock="{{ $product->stock_quantity }}">
                        <div class="flex justify-between items-start">
                            <div class="flex items-start">
                                <span class="product-icon w-10 h-10 mr-3 rounded-lg flex items-center justify-center flex-shrink-0"><i class="fas {{ $icon }}"></i></span>
                                <div>
                                    <h4 class="font-semibold text-gray-800 dark:text-white">{{ $product->name }}</h4>
                                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ $product->category->name ?? ($product->sku ?? 'No SKU') }}</p>
                                </div>
                            </div>
                            <span class="ml-2 whitespace-nowrap text-lg font-bold text-brand-600 dark:text-brand-400">KSh {{ number_format($product->price, fmod($product->price, 1) ? 2 : 0) }}</span>
                        </div>
                        <div class="mt-2 flex justify-between items-center">
                            <span class="text-sm {{ $product->stock_quantity <= 0 ? 'text-red-600 dark:text-red-400' : 'text-gray-600 dark:text-gray-400' }}">
                                Stock: {{ $product->stock_quantity }}
                            </span>
                            @if($product->stock_quantity > 0)
                                <button class="add-to-cart-btn bg-brand-600 hover:bg-brand-700 text-white text-sm px-3 py-1 rounded-lg transition"
                                        data-id="{{ $product->id }}"
                                        data-name="{{ $product->name }}"
                                        data-price="{{ $product->price }}">
                                    <i class="fas fa-cart-plus mr-1"></i> Add
                                </button>
                            @else
                                <span class="text-red-600 dark:text-red-400 text-sm">Out of stock</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- No Results Message -->
            <div id="no-results" class="text-center py-12 hidden">
                <i class="fas fa-search text-6xl text-gray-300 dark:text-gray-600 mb-4"></i>
                <p class="text-gray-500 dark:text-gray-400 text-lg">No products found matching your search</p>
                <button id="clear-search-btn" class="mt-4 px-4 py-2 bg-brand-600 hover:bg-brand-700 text-white rounded-lg transition shadow">
                    Show All Products
                </button>
            </div>
        </div>
    </div>

    <!-- Right: Cart -->
    <div class="lg:col-span-1">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 p-6 sticky top-24">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Current Sale</h3>

            <div id="cart-items" class="space-y-3 max-h-96 overflow-y-auto mb-4">
                @forelse($cart as $item)
                    <div class="cart-item flex justify-between items-center p-2 bg-gray-50 dark:bg-gray-700 rounded-lg" data-id="{{ $item['id'] }}">
                        <div class="flex-1">
                            <p class="font-medium text-gray-800 dark:text-white">{{ $item['name'] }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">KSh {{ number_format($item['unit_price'], 2) }} each</p>
                        </div>
                        <div class="text-right">
                            <p class="font-bold text-gray-800 dark:text-white item-subtotal">KSh {{ number_format($item['subtotal'], 2) }}</p>
                            <div class="flex items-center justify-end space-x-2 mt-1">
                                <input type="number" 
                                       class="cart-quantity-input w-16 px-2 py-1 text-sm border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:outline-none focus:ring-2 focus:ring-brand-500"
                                       value="{{ $item['quantity'] }}"
                                       min="1"
                                       data-id="{{ $item['id'] }}"
                                       style="text-align: center;">
                                <button class="cart-remove text-gray-500 hover:text-red-600" title="Remove item" data-id="{{ $item['id'] }}">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="text-gray-500 dark:text-gray-400 text-center py-4">Cart is empty</p>
                @endforelse
            </div>

            <div class="border-t border-gray-200 dark:border-gray-700 pt-4 mb-4">
                <div class="flex justify-between items-center mb-2">
                    <span class="text-gray-600 dark:text-gray-400">Subtotal (excl. tax)</span>
                    <span id="cart-subtotal" class="font-semibold text-gray-800 dark:text-white">
                        KSh {{ number_format($totals['subtotal'], 2) }}
                    </span>
                </div>
                <div class="flex justify-between items-center mb-2">
                    <span class="text-gray-600 dark:text-gray-400">Tax ({{ config('pos.tax_rate', 16) }}%)</span>
                    <span id="cart-tax" class="font-semibold text-gray-800 dark:text-white">
                        KSh {{ number_format($totals['tax'], 2) }}
                    </span>
                </div>
                @if($totals['discount'] > 0)
                <div class="flex justify-between items-center mb-2">
                    <span class="text-gray-600 dark:text-gray-400">Customer discount</span>
                    <span class="font-semibold text-gray-800 dark:text-white">− KSh {{ number_format($totals['discount'], 2) }}</span>
                </div>
                @endif
                <div class="flex justify-between items-center text-lg font-bold">
                    <span class="text-gray-800 dark:text-white">Total</span>
                    <span id="cart-total" class="text-brand-600 dark:text-brand-400">
                        KSh {{ number_format($totals['total'], 2) }}
                    </span>
                </div>
            </div>

            <form action="{{ route('pos.checkout') }}" method="POST" id="checkout-form">
                @csrf
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Payment Method</label>
                    <select name="payment_method" id="payment_method" class="w-full px-3 py-2 rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-brand-500 focus:ring-brand-500" required>
                        @foreach(['cash' => 'Cash', 'mobile_money' => 'M-Pesa', 'card' => 'Card', 'credit' => 'Credit'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('payment_method', $openPayment ? 'mobile_money' : 'cash') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div id="mpesa-panel" class="mpesa-panel mb-4 rounded-lg p-4 hidden">
                    @if($mpesa['test'])
                        <p class="mb-3 rounded bg-yellow-100 text-yellow-900 text-sm font-semibold p-2">Test mode: no real money is received.</p>
                    @endif
                    @if($mpesa['till'])
                        <p class="text-sm">Customer pays <strong>KSh {{ number_format($mpesa['due']) }}</strong> to Till (Buy Goods)</p>
                        <p class="text-3xl font-bold tracking-wide mb-3">{{ $mpesa['till'] }}</p>
                    @else
                        <p class="text-sm mb-3">The till number is not set. An admin can add it under Settings, M-Pesa.</p>
                    @endif

                    @if($mpesa['ready'])
                        <label for="mpesa_phone" class="block text-sm font-medium mb-1">Customer's phone number</label>
                        <div class="space-y-2 mb-2">
                            <input type="tel" id="mpesa_phone" inputmode="tel" autocomplete="off" placeholder="0712 345 678"
                                   class="w-full px-3 py-2 rounded-lg border border-gray-300 bg-white text-gray-900">
                            <button type="button" id="mpesa-send" class="bg-green-700 hover:bg-green-800 text-white font-medium w-full py-2 px-4 rounded-lg transition">Send request</button>
                        </div>
                    @endif
                    <p id="mpesa-status" role="status" class="text-sm font-medium mb-2 empty:hidden"></p>

                    <label for="mpesa_code" class="block text-sm font-medium mb-1">{{ $mpesa['ready'] ? 'Or type the code from the M-Pesa message' : 'Code from the M-Pesa message' }}</label>
                    <input type="text" name="mpesa_code" id="mpesa_code" value="{{ old('mpesa_code') }}" maxlength="13" autocomplete="off" placeholder="SLR4K7T2QX"
                           class="w-full px-3 py-2 rounded-lg border border-gray-300 bg-white text-gray-900 uppercase">
                    <p class="text-xs mt-1">Check that the message reached the shop's phone too. A typed code is not checked with Safaricom.</p>
                    <input type="hidden" name="mpesa_payment_id" id="mpesa_payment_id">
                </div>
                <div id="credit-panel" class="mb-4 rounded-lg p-4 bg-orange-50 text-orange-900 border border-orange-200 space-y-2 hidden">
                    <p class="text-sm font-medium">Who is taking this on credit?</p>
                    <select name="credit_customer_id" id="credit_customer_id" class="w-full rounded-lg border border-gray-300 text-gray-900">
                        <option value="">Choose a customer</option>
                        @foreach($customers as $customer)<option value="{{ $customer->id }}" @selected(old('credit_customer_id') == $customer->id)>{{ $customer->name }}{{ $customer->phone ? ' ('.$customer->phone.')' : '' }}</option>@endforeach
                    </select>
                    <input name="credit_customer_name" id="credit_customer_name" value="{{ old('credit_customer_name') }}" maxlength="255" placeholder="Or type a new customer's name" class="w-full rounded-lg border border-gray-300 text-gray-900">
                    <p class="text-xs">The amount goes to Customer Debts.</p>
                </div>
                <div class="mb-4" id="amount-box">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Amount Paid</label>
                    <input type="number" step="0.01" min="0" name="amount_paid" id="amount_paid" value="{{ old('amount_paid') }}"
                           class="w-full px-3 py-2 rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-brand-500 focus:ring-brand-500"
                           required>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Notes</label>
                    <textarea name="notes" rows="1" class="w-full px-3 py-2 rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-brand-500 focus:ring-brand-500"></textarea>
                </div>

                <div class="flex space-x-2">
                    <button type="button" id="clear-cart-btn" class="flex-1 bg-gray-500 hover:bg-gray-600 text-white font-medium py-2 px-4 rounded-lg transition shadow">
                        Clear
                    </button>
                    <button type="submit" id="checkout-btn" class="flex-1 bg-green-600 hover:bg-green-700 text-white font-medium py-2 px-4 rounded-lg transition shadow">
                        Complete Sale
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Quantity Modal -->
<div id="quantity-modal" class="fixed inset-0 bg-gray-900 bg-opacity-50 hidden items-center justify-center z-50 transition-all duration-300">
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl border border-gray-200 dark:border-gray-700 p-8 max-w-md w-full mx-4 transform transition-all duration-300 scale-95 opacity-0" id="modal-content">
        <div class="text-center mb-6">
            <div class="w-20 h-20 bg-brand-100 dark:bg-brand-900 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-shopping-cart text-3xl text-brand-600 dark:text-brand-400"></i>
            </div>
            <h3 class="text-2xl font-bold text-gray-800 dark:text-white mb-2" id="modal-product-name">Product Name</h3>
            <p class="text-gray-600 dark:text-gray-400" id="modal-product-price">KSh 0.00</p>
        </div>

        <div class="mb-6">
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2 text-center">Enter Quantity</label>
            <div class="flex items-center justify-center space-x-3">
                <button type="button" id="modal-qty-down" class="w-12 h-12 rounded-full bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 dark:hover:bg-gray-600 flex items-center justify-center text-2xl font-bold text-gray-700 dark:text-gray-300 transition">
                    <i class="fas fa-minus"></i>
                </button>
                <input type="number" id="modal-quantity" value="" placeholder="0" min="0" 
                       class="w-24 h-12 text-center text-xl font-bold border-2 border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:border-brand-500 focus:ring-brand-500"
                       style="text-align: center;">
                <button type="button" id="modal-qty-up" class="w-12 h-12 rounded-full bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 dark:hover:bg-gray-600 flex items-center justify-center text-2xl font-bold text-gray-700 dark:text-gray-300 transition">
                    <i class="fas fa-plus"></i>
                </button>
            </div>
            <p class="text-sm text-gray-500 dark:text-gray-400 text-center mt-2" id="modal-stock-info">Available stock: <span id="modal-stock">0</span></p>
            <p class="text-xs text-red-500 dark:text-red-400 text-center mt-1" id="modal-error-message"></p>
        </div>

        <div class="flex justify-end space-x-3">
            <button type="button" id="modal-cancel" class="px-6 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition shadow-sm">
                Cancel
            </button>
            <button type="button" id="modal-confirm" class="px-6 py-2.5 bg-brand-600 hover:bg-brand-700 text-white rounded-lg transition shadow flex items-center">
                <i class="fas fa-check mr-2"></i> Add to Cart
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
    const csrfToken = '{{ csrf_token() }}';
    const taxRate = {{ config('pos.tax_rate', 16) }};

    // DOM elements
    const searchInput = document.getElementById('product-search');
    const productsContainer = document.getElementById('products-container');
    const noResults = document.getElementById('no-results');
    const clearSearchBtn = document.getElementById('clear-search-btn');
    const productCards = document.querySelectorAll('.product-card');

    // Simple live search – filters products as you type
    searchInput.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase().trim();
        let visibleCount = 0;
        
        productCards.forEach(card => {
            const name = card.dataset.name || '';
            const sku = card.dataset.sku || '';
            
            // Check if search term matches name or SKU
            if (name.includes(searchTerm) || sku.includes(searchTerm)) {
                card.style.display = ''; // show
                visibleCount++;
            } else {
                card.style.display = 'none'; // hide
            }
        });
        
        // Show/hide no results message
        if (visibleCount === 0 && searchTerm !== '') {
            noResults.classList.remove('hidden');
        } else {
            noResults.classList.add('hidden');
        }
    });

    // Clear search
    clearSearchBtn.addEventListener('click', function() {
        searchInput.value = '';
        productCards.forEach(card => card.style.display = '');
        noResults.classList.add('hidden');
    });

    // Modal elements
    const modal = document.getElementById('quantity-modal');
    const modalContent = document.getElementById('modal-content');
    const modalProductName = document.getElementById('modal-product-name');
    const modalProductPrice = document.getElementById('modal-product-price');
    const modalStock = document.getElementById('modal-stock');
    const modalQuantity = document.getElementById('modal-quantity');
    const modalErrorMessage = document.getElementById('modal-error-message');
    const modalConfirm = document.getElementById('modal-confirm');
    const modalCancel = document.getElementById('modal-cancel');
    const modalQtyUp = document.getElementById('modal-qty-up');
    const modalQtyDown = document.getElementById('modal-qty-down');

    let currentProductId = null;
    let currentProductStock = 0;

    // Show modal
    function showModal(productId, productName, productPrice, productStock) {
        currentProductId = productId;
        currentProductStock = productStock;
        
        modalProductName.textContent = productName;
        modalProductPrice.textContent = 'KSh ' + parseFloat(productPrice).toFixed(2);
        modalStock.textContent = productStock;
        modalQuantity.value = '';
        modalErrorMessage.textContent = '';
        
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        
        setTimeout(() => {
            modalContent.classList.remove('scale-95', 'opacity-0');
            modalContent.classList.add('scale-100', 'opacity-100');
        }, 10);
        
        setTimeout(() => modalQuantity.focus(), 100);
    }

    // Hide modal
    function hideModal() {
        modalContent.classList.remove('scale-100', 'opacity-100');
        modalContent.classList.add('scale-95', 'opacity-0');
        
        setTimeout(() => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }, 300);
    }

    // Attach add-to-cart buttons
    document.querySelectorAll('.add-to-cart-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            let productId = this.dataset.id;
            let productName = this.dataset.name;
            let productPrice = this.dataset.price;
            let productCard = this.closest('.product-card');
            let productStock = productCard ? productCard.dataset.stock : 0;
            
            showModal(productId, productName, productPrice, productStock);
        });
    });

    // Modal quantity controls
    modalQtyUp.addEventListener('click', function() {
        let currentVal = parseInt(modalQuantity.value);
        if (isNaN(currentVal) || currentVal === '') {
            modalQuantity.value = 1;
        } else {
            let newVal = currentVal + 1;
            if (newVal <= currentProductStock) {
                modalQuantity.value = newVal;
                modalErrorMessage.textContent = '';
            } else {
                modalErrorMessage.textContent = 'Maximum available stock is ' + currentProductStock;
            }
        }
    });

    modalQtyDown.addEventListener('click', function() {
        let currentVal = parseInt(modalQuantity.value);
        if (isNaN(currentVal) || currentVal === '') {
            modalQuantity.value = 1;
        } else if (currentVal > 1) {
            modalQuantity.value = currentVal - 1;
            modalErrorMessage.textContent = '';
        }
    });

    modalQuantity.addEventListener('input', function() {
        let val = this.value.trim();
        
        if (val === '') {
            modalErrorMessage.textContent = '';
            return;
        }
        
        let numVal = parseInt(val);
        
        if (isNaN(numVal)) {
            this.value = '';
            modalErrorMessage.textContent = '';
            return;
        }
        
        if (val.length > 1 && val.startsWith('0')) {
            this.value = numVal.toString();
        }
        
        if (numVal > currentProductStock) {
            modalErrorMessage.textContent = 'Warning: Exceeds available stock (' + currentProductStock + ')';
        } else if (numVal < 1) {
            modalErrorMessage.textContent = 'Quantity must be at least 1';
        } else {
            modalErrorMessage.textContent = '';
        }
    });

    modalConfirm.addEventListener('click', function() {
        let quantityInput = modalQuantity.value.trim();
        
        if (quantityInput === '') {
            alert('Please enter a quantity.');
            modalQuantity.focus();
            return;
        }
        
        let quantity = parseInt(quantityInput);
        
        if (isNaN(quantity)) {
            alert('Please enter a valid number.');
            modalQuantity.value = '';
            modalQuantity.focus();
            return;
        }
        
        if (quantity < 1) {
            alert('Quantity must be at least 1.');
            modalQuantity.value = '';
            modalQuantity.focus();
            return;
        }
        
        if (quantity > currentProductStock) {
            alert('Cannot add more than available stock (' + currentProductStock + ').');
            modalQuantity.focus();
            return;
        }
        
        fetch('{{ route("pos.cart.add") }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Content-Type': 'application/json' },
            body: JSON.stringify({ product_id: currentProductId, quantity: quantity })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                hideModal();
                window.location.reload();
            } else {
                alert(data.message || 'Failed to add item.');
            }
        })
        .catch(err => alert('Network error.'));
    });

    modalCancel.addEventListener('click', hideModal);

    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            hideModal();
        }
    });

    // Cart quantity handlers
    function attachQuantityInputHandlers() {
        document.querySelectorAll('.cart-quantity-input').forEach(input => {
            let timeout;
            
            input.removeEventListener('input', handleInput);
            input.removeEventListener('keypress', handleKeyPress);
            
            function handleInput(e) {
                clearTimeout(timeout);
                let productId = this.dataset.id;
                let newQuantity = parseInt(this.value);
                
                if (isNaN(newQuantity) || newQuantity < 1) {
                    this.value = 1;
                    newQuantity = 1;
                }
                
                timeout = setTimeout(() => {
                    updateCartQuantity(productId, newQuantity);
                }, 500);
            }
            
            function handleKeyPress(e) {
                if (e.key === 'Enter') {
                    clearTimeout(timeout);
                    let productId = this.dataset.id;
                    let newQuantity = parseInt(this.value);
                    
                    if (isNaN(newQuantity) || newQuantity < 1) {
                        this.value = 1;
                        newQuantity = 1;
                    }
                    
                    updateCartQuantity(productId, newQuantity);
                }
            }
            
            input.addEventListener('input', handleInput);
            input.addEventListener('keypress', handleKeyPress);
        });
    }

    document.querySelectorAll('.cart-remove').forEach(btn => {
        btn.addEventListener('click', function() {
            removeFromCart(this.dataset.id);
        });
    });

    function updateCartQuantity(productId, newQuantity) {
        fetch('{{ route("pos.cart.update") }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Content-Type': 'application/json' },
            body: JSON.stringify({ product_id: productId, quantity: newQuantity })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                window.location.reload();
            } else {
                alert(data.message || 'Failed to update quantity.');
            }
        })
        .catch(err => alert('Network error.'));
    }

    function removeFromCart(productId) {
        fetch('{{ route("pos.cart.remove") }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Content-Type': 'application/json' },
            body: JSON.stringify({ product_id: productId })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                window.location.reload();
            } else {
                alert(data.message || 'Failed to remove item.');
            }
        })
        .catch(err => alert('Network error.'));
    }

    document.getElementById('clear-cart-btn').addEventListener('click', function() {
        if (confirm('Clear the entire cart?')) {
            fetch('{{ route("pos.cart.clear") }}', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                }
            });
        }
    });

    // Paying by M-Pesa
    const checkoutForm = document.getElementById('checkout-form');
    const paymentMethod = document.getElementById('payment_method');
    const amountPaidInput = document.getElementById('amount_paid');
    const mpesaCode = document.getElementById('mpesa_code');
    const mpesaPaymentId = document.getElementById('mpesa_payment_id');
    const mpesaStatus = document.getElementById('mpesa-status');
    const mpesaSend = document.getElementById('mpesa-send');
    const mpesaDue = {{ $mpesa['due'] }};
    const openPayment = {{ Js::from($openPayment?->only('id', 'status', 'amount', 'phone')) }};

    function showPaymentFields() {
        const mpesa = paymentMethod.value === 'mobile_money';
        document.getElementById('mpesa-panel').classList.toggle('hidden', !mpesa);
        const credit = paymentMethod.value === 'credit';
        document.getElementById('credit-panel').classList.toggle('hidden', !credit);
        document.getElementById('amount-box').classList.toggle('hidden', mpesa || credit);
        amountPaidInput.required = !mpesa && !credit;
    }
    paymentMethod.addEventListener('change', function() {
        showPaymentFields();
        document.getElementById('checkout-btn').scrollIntoView({ block: 'end', behavior: 'smooth' });
    });
    showPaymentFields();

    function mpesaReceived(payment) {
        if (payment.amount !== mpesaDue) {
            mpesaStatus.textContent = 'KSh ' + payment.amount.toLocaleString() + ' was received from ' + payment.phone + ' but is not on a sale yet. Put the same items in the cart to finish that sale.';
            return;
        }
        mpesaStatus.textContent = 'Paid. Finishing the sale…';
        mpesaPaymentId.value = payment.id;
        checkoutForm.requestSubmit();
    }

    async function mpesaWait(id) {
        if (mpesaSend) mpesaSend.disabled = true;
        const started = Date.now();
        while (Date.now() - started < 120000) {
            await new Promise(done => setTimeout(done, 5000));
            let payment;
            try {
                const reply = await fetch('{{ url('/mpesa/query') }}/' + id, { headers: { Accept: 'application/json' } });
                if (!reply.ok) throw new Error();
                payment = await reply.json();
            } catch (e) {
                mpesaStatus.textContent = 'No connection. Still trying…';
                continue;
            }
            if (payment.status === 'paid') return mpesaReceived(payment);
            if (payment.status === 'failed') {
                mpesaStatus.textContent = payment.message;
                if (mpesaSend) mpesaSend.disabled = false;
                return;
            }
            mpesaStatus.textContent = payment.message || 'Waiting for the customer to enter their M-Pesa PIN…';
        }
        mpesaStatus.textContent = 'No answer yet. If the customer has paid, type the code from their message. Do not send another request until you have checked their phone.';
        if (mpesaSend) mpesaSend.disabled = false;
    }

    mpesaSend?.addEventListener('click', async function() {
        mpesaSend.disabled = true;
        mpesaStatus.textContent = 'Sending…';
        try {
            const reply = await fetch('{{ route('mpesa.initiate') }}', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({ phone: document.getElementById('mpesa_phone').value })
            });
            const payment = await reply.json();
            if (!reply.ok) throw new Error(payment.message);
            mpesaStatus.textContent = 'Sent. Ask the customer to enter their M-Pesa PIN.';
            mpesaWait(payment.id);
        } catch (e) {
            mpesaStatus.textContent = e.message || 'The request could not be sent.';
            mpesaSend.disabled = false;
        }
    });

    if (openPayment && openPayment.status === 'paid') {
        // Wait for a press here, so nothing is sold just by opening the page.
        mpesaStatus.textContent = 'KSh ' + openPayment.amount.toLocaleString() + ' was received from ' + openPayment.phone + (openPayment.amount === mpesaDue
            ? '. Press Complete Sale to finish.' : ' but is not on a sale yet. Put the same items in the cart to finish that sale.');
        if (openPayment.amount === mpesaDue) mpesaPaymentId.value = openPayment.id;
    } else if (openPayment) {
        mpesaStatus.textContent = 'Checking the last request…';
        mpesaWait(openPayment.id);
    }

    checkoutForm.addEventListener('submit', function(e) {
        if (paymentMethod.value === 'mobile_money') {
            if (mpesaCode.value.trim()) mpesaPaymentId.value = '';
            if (!mpesaCode.value.trim() && !mpesaPaymentId.value) {
                e.preventDefault();
                mpesaStatus.textContent = 'Type the M-Pesa code before you complete the sale.';
                mpesaCode.focus();
            }
            return;
        }
        if (paymentMethod.value === 'credit') {
            if (!document.getElementById('credit_customer_id').value && !document.getElementById('credit_customer_name').value.trim()) {
                e.preventDefault();
                alert('Choose the customer, or type a new name.');
            }
            return;
        }
        const total = parseFloat(document.getElementById('cart-total').innerText.replace(/[^0-9.]/g, ''));
        if ((parseFloat(amountPaidInput.value) || 0) < total) {
            e.preventDefault();
            alert('Amount paid is less than total (' + taxRate + '% tax included).');
        }
    });

    document.addEventListener('DOMContentLoaded', function() {
        attachQuantityInputHandlers();
        
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
                hideModal();
            }
        });
    });
</script>
@endpush
@endsection