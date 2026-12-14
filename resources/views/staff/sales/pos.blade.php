@extends('layouts.app')

@section('title', 'POS Terminal - Ohaiyo Japan Surplus')

@section('content')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">

  <link rel="stylesheet" href="{{ asset('css/pos.css') }}">

    <div class="pos-screen">

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show pos-alert" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show pos-alert" role="alert">
                {{ $errors->first() }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <form method="GET" action="{{ route('staff.pos') }}" id="posFilterForm">
            <div class="pos-layout">
                <section class="pos-catalog" aria-label="Product catalog">
                    

                    <div class="pos-search mb-3">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <input type="search" name="search" value="{{ request('search') }}" placeholder="Search..." aria-label="Search name, SKU, or location" autocomplete="off">
                    </div>

                    <div class="mb-3">
                        <select name="location_tag" class="form-select form-select-sm" aria-label="Filter by item location" onchange="this.form.requestSubmit()">
                            <option value="">All item locations</option>
                            @foreach($locationTags as $locationTag)
                                <option value="{{ $locationTag }}" @selected(request('location_tag') === $locationTag)>{{ $locationTag }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="pos-categories" aria-label="Filter by category">
                        <input type="hidden" name="category_id" id="categoryIdInput" value="{{ request('category_id') }}">

                        <button type="button" data-category-id="" class="pos-category {{ request('category_id') == '' ? 'active' : '' }}" aria-pressed="{{ request('category_id') == '' ? 'true' : 'false' }}">
                            All stock
                        </button>

                        @foreach($categories as $cat)
                            <button type="button" data-category-id="{{ $cat->id }}" class="pos-category {{ request('category_id') == $cat->id ? 'active' : '' }}" aria-pressed="{{ request('category_id') == $cat->id ? 'true' : 'false' }}">
                                {{ $cat->name }}
                            </button>
                        @endforeach
                    </div>

                    <div class="pos-products-grid">
                        @forelse($products as $product)
                            @php
                                $stockRecord = $product->inventories->first();
                                $currentStock = (int) ($stockRecord?->current_stock ?? 0);
                                $inspectionImageUrls = collect([$product->image])
                                    ->filter()
                                    ->merge($product->images->pluck('image'))
                                    ->unique()
                                    ->map(fn ($imagePath) => asset('images/products/' . basename($imagePath)))
                                    ->values()
                                    ->all();
                                $inspectionImagesJson = json_encode($inspectionImageUrls, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG);
                                $inspectionCondition = $product->condition ?: 'Not specified';
                                $inspectionRemarks = $product->remarks ?: 'No additional notes.';
                                $posSetOptions = $product->category?->supportsProductSets()
                                    ? $product->sets->map(function ($set) use ($product, $currentStock) {
                                    return [
                                        'id' => (int) $set->id,
                                        'name' => $set->name,
                                        'description' => $set->description,
                                        'price' => (float) $set->set_price,
                                        'items_per_bundle' => $set->items_per_bundle,
                                        'components' => [[
                                            'id' => (int) $product->id,
                                            'name' => $product->name,
                                            'quantity' => $set->items_per_bundle,
                                            'stock' => $currentStock,
                                        ]],
                                    ];
                                })->values()
                                    : collect();
                            @endphp
                            <article class="pos-product">
                                <div class="pos-product-image">
                                    @if($inspectionImageUrls)
                                        <button
                                            type="button"
                                            class="border-0 p-0 bg-transparent w-100 h-100 image-inspection-trigger"
                                            data-image-inspection-trigger
                                            data-image-inspection-title="{{ $product->name }}"
                                            data-image-inspection-condition="{{ $inspectionCondition }}"
                                            data-image-inspection-remarks="{{ $inspectionRemarks }}"
                                            data-image-inspection-images="{{ $inspectionImagesJson }}"
                                            data-bs-toggle="modal"
                                            data-bs-target="#imageInspectionModal"
                                            aria-label="Inspect photos and condition of {{ $product->name }}"
                                        >
                                            <img src="{{ $inspectionImageUrls[0] }}" alt="{{ $product->name }}" loading="lazy">
                                            <span class="image-inspection-indicator" aria-hidden="true">
                                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                            </span>
                                        </button>
                                    @else
                                        <i class="fa-solid fa-box-open text-secondary" aria-hidden="true" style="font-size: 25px;"></i>
                                    @endif
                                    <span class="pos-stock {{ $currentStock > 0 ? '' : 'out' }}">
                                        {{ $currentStock }} IN STOCK
                                    </span>
                                </div>
                                <div class="pos-product-body">
                                    <h3 class="pos-product-name" title="{{ $product->name }}">{{ $product->name }}</h3>
                                    <span class="badge text-bg-light border text-secondary fw-normal mb-2">
                                        <i class="fa-solid fa-location-dot me-1" aria-hidden="true"></i>{{ $product->locationTag?->name ?? ($product->location ?: 'Location not tagged') }}
                                    </span>
                                    <div class="pos-product-footer">
                                        <span class="pos-price">Single ₱{{ number_format($product->sale_price ?? $product->price, 2) }}</span>
                                        <div class="pos-product-actions">
                                            <button
                                                type="button"
                                                class="pos-add-button"
                                                data-add-product
                                                data-product-id="{{ $product->id }}"
                                                data-product-name="{{ $product->name }}"
                                                data-product-price="{{ $product->sale_price ?? $product->price }}"
                                                data-product-category-id="{{ $product->category_id }}"
                                                data-product-condition="{{ $product->condition }}"
                                                data-product-stock="{{ $currentStock }}"
                                                data-product-sets="{{ $posSetOptions->toJson() }}"
                                                {{ $currentStock <= 0 ? 'disabled' : '' }}
                                                title="Add paid item"
                                                aria-label="Add {{ $product->name }} to order"
                                            >
                                                <i class="fa-solid fa-plus" aria-hidden="true"></i> Add
                                            </button>
                                            <button
                                                type="button"
                                                data-add-free-product
                                                data-product-id="{{ $product->id }}"
                                                data-product-name="{{ $product->name }}"
                                                data-product-price="{{ $product->sale_price ?? $product->price }}"
                                                data-product-category-id="{{ $product->category_id }}"
                                                data-product-condition="{{ $product->condition }}"
                                                data-product-stock="{{ $currentStock }}"
                                                class="pos-gift-button"
                                                {{ $currentStock <= 0 ? 'disabled' : '' }}
                                                title="Add free item"
                                                aria-label="Add {{ $product->name }} as a free item"
                                            >
                                                <i class="fa-solid fa-gift" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        @empty
                            <div class="pos-empty">
                                <i class="fa-solid fa-box-open" aria-hidden="true"></i>
                                No products available for your branch.
                            </div>
                        @endforelse
                    </div>

                    <div class="pos-pagination">
                        {{ $products->links() }}
                    </div>
                </section>

                <aside class="pos-order-panel" aria-label="Current order">
                    <div class="pos-order-heading">
                        <div>
                            <span class="pos-order-kicker">Order slip <span class="pos-order-count" id="posCartCount">0 items</span></span>
                            <h2>My Order</h2>
                        </div>
                        <button type="button" onclick="clearCart()" class="pos-clear" title="Clear order" aria-label="Clear order">
                            <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                        </button>
                    </div>

                    <div class="cart-items">
                            <div class="py-4 text-center d-flex flex-column justify-content-center align-items-center">
                                <div class="text-muted opacity-50 mb-2" style="font-size: 26px;"><i class="fa-solid fa-basket-shopping" style="color: #a9b4a8;"></i></div>
                                <span class="text-muted small">No items added yet.</span>
                            </div>
                    </div>

                    <div class="pos-summary">
                            <div class="pos-summary-row">
                                <span>Subtotal</span>
                                <span class="fw-semibold text-dark" id="posSubtotal">₱0.00</span>
                            </div>
                            <div class="pos-summary-row pos-summary-total">
                                <span>Total Amount</span>
                                <strong class="fs-4" id="posGrandTotal">₱0.00</strong>
                            </div>
                    </div>

                    <button type="button" onclick="proceedToCheckout()" class="pos-checkout d-flex align-items-center justify-content-center gap-2">
                        Checkout <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </button>
                </aside>

            </div>
        </form>

    </div>

    <div class="modal fade" id="productChoiceModal" tabindex="-1" aria-labelledby="productChoiceModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header">
                    <div>
                        <h2 class="modal-title fs-5 fw-bold" id="productChoiceModalLabel">Choose how to add this product</h2>
                        <div class="small text-muted" id="productChoiceProductName"></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="d-grid gap-2" id="productChoiceList"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="checkoutModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 18px;">
                <form action="{{ route('staff.sales.store') }}" method="POST" onsubmit="return prepareCheckoutData();">
                    @csrf
                    <input type="hidden" name="cart_data" id="cartDataInput">
                    <div class="modal-header bg-light border-bottom">
                        <h5 class="modal-title fw-bold"><i class="fa-solid fa-cash-register text-danger me-2"></i>Checkout</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row g-4">
                            <div class="col-md-7">
                                <h6 class="fw-bold mb-3">Order Summary</h6>
                                <div id="checkoutModalItems" class="border rounded-3 p-3" style="max-height: 260px; overflow-y: auto;"></div>
                            </div>
                            <div class="col-md-5">
                                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Total</span><strong id="checkoutTotal">₱0.00</strong></div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Discount</label>
                                    <select name="discount_id" id="discountRule" class="form-select mb-2" onchange="updateCheckoutTotals()">
                                        <option value="">No discount rule</option>
                                        @foreach($discounts as $discount)
                                            <option
                                                value="{{ $discount->id }}"
                                                data-type="{{ $discount->discount_type }}"
                                                data-value="{{ $discount->discount_value }}"
                                                data-minimum="{{ $discount->min_purchase }}"
                                                data-category="{{ $discount->category_id }}"
                                                data-condition="{{ $discount->applicable_condition }}"
                                            >{{ $discount->name }} ({{ $discount->discount_type === 'percentage' ? $discount->discount_value . '%' : '₱' . number_format($discount->discount_value, 2) }}, min ₱{{ number_format($discount->min_purchase, 2) }})</option>
                                        @endforeach
                                    </select>
                                    <div class="input-group"><span class="input-group-text">₱</span><input type="number" min="0" step="0.01" name="discount" id="manualDiscount" data-discount-limit="{{ config('pos.manual_discount_limit_percent', 10) }}" class="form-control" value="0" oninput="updateCheckoutTotals()"></div>
                                    <small class="form-text text-muted">Manual discounts above {{ config('pos.manual_discount_limit_percent', 10) }}% of the bill require an owner or manager login.</small>
                                </div>
                                <div id="discountAuthorizationFields" class="border rounded-3 p-3 mb-3" hidden>
                                    <div class="small fw-semibold mb-2">Manager authorization required</div>
                                    <input type="email" name="authorization_email" class="form-control mb-2" placeholder="Owner or manager email" autocomplete="username">
                                    <input type="password" name="password" class="form-control" placeholder="Authorization password" autocomplete="current-password">
                                </div>
                                <div class="d-flex justify-content-between mb-3"><span class="text-muted">Amount Due</span><strong class="text-danger" id="checkoutDue">₱0.00</strong></div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Cash Tendered</label>
                                    <div class="input-group"><span class="input-group-text">₱</span><input type="number" min="0" step="0.01" name="money_received" id="cashTendered" class="form-control" required oninput="updateCheckoutTotals()"></div>
                                </div>
                                <div class="d-flex justify-content-between border-top pt-3"><span class="fw-bold">Change</span><strong class="text-success" id="checkoutChange">₱0.00</strong></div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light"><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-danger px-4">Complete Sale</button></div>
                </form>
            </div>
        </div>
    </div>

    @include('staff.partials.image-inspection-modal')

    <script src="{{ asset('js/pos.js') }}"></script>
    <script src="{{ asset('js/image-inspection.js') }}"></script>
@endsection