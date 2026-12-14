@extends('layouts.app')

@section('title', 'Admin Dashboard - Ohaiyo Japan Surplus')

@section('content')
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/product.css') }}">
    
    <!--Sidebar-->
    @include('dashboard.sidebar')

    <div class="content-wrapper">
        <div class="page-section active-page" id="page-products"> 
            
            <!-- Header Section -->
            <!-- Header Section -->
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <div>
                    <h4 class="fw-bold text-dark mb-1" style="letter-spacing: -0.5px;">Product Management</h4>
                    <p class="text-muted small mb-0">Manage product catalog, details, categories, and pricing information across the system.</p>
                </div>
                
                <button type="button" class="btn btn-danger btn-sm px-3 py-2 fw-semibold shadow-sm d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#addProductModal" style="border-radius: 10px; transition: all 0.2s;">
                    <i class="fa-solid fa-plus"></i> Add Product
                </button>
            </div>

            @if($errors->any())
                <div class="alert alert-danger" role="alert">
                    <strong>Product could not be saved.</strong>
                    <ul class="mb-0 mt-2">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <datalist id="location-tag-options">
                @foreach($locationTags as $locationTag)
                    <option value="{{ $locationTag }}"></option>
                @endforeach
            </datalist>

            <!-- ADD PRODUCT MODAL -->
            <div class="modal fade" id="addProductModal" tabindex="-1" aria-labelledby="addProductModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg">
                    <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
                        <div class="modal-header bg-light px-4 py-3 border-bottom">
                            <h5 class="modal-title fw-bold text-dark" id="addProductModalLabel">Add New Product</h5>
                            <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        
                        <form action="{{ route('owner.product.store') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="modal-body p-4">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-semibold text-secondary" style="font-size: 13px;">Product Name</label>
                                        <input type="text" name="name" class="form-control bg-light border-0 py-2" required style="border-radius: 10px;">
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-semibold text-secondary" style="font-size: 13px;">Category</label>
                                        <select name="category_id" class="form-select bg-light border-0 py-2" required style="border-radius: 10px;" data-product-category>
                                            <option value="">Select Category</option>
                                            @foreach($categories ?? [] as $category)
                                                <option value="{{ $category->id }}" data-category-name="{{ $category->name }}">{{ $category->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label fw-semibold text-secondary" style="font-size: 13px;">Supplier Price (₱)</label>
                                        <input type="number" step="0.01" min="0" name="supplier_price" class="form-control bg-light border-0 py-2" required style="border-radius: 10px;">
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label fw-semibold text-secondary" style="font-size: 13px;">Sale Price (₱)</label>
                                        <input type="number" step="0.01" min="0" name="sale_price" class="form-control bg-light border-0 py-2" required style="border-radius: 10px;">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold text-secondary" style="font-size: 13px;">Stock by Branch</label>
                                    <div class="row">
                                        @foreach($branches as $branch)
                                            <div class="col-md-3 mb-3">
                                                <label class="form-label text-secondary" style="font-size: 12px;">{{ $branch->branch_name }}</label>
                                                <input type="number" name="stock[{{ $branch->id }}]" min="0" step="1" value="0" class="form-control bg-light border-0 py-2" required aria-label="Stock quantity for {{ $branch->branch_name }}">
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            
                                <div class="mb-2">
                                    <label class="form-label fw-semibold text-secondary" style="font-size: 13px;">Product Photos</label>
                                    <input type="file" name="images[]" class="form-control bg-light border-0 py-2" id="images" accept="image/*" multiple style="border-radius: 10px;">
                                    <div class="form-text" style="font-size: 11px;">Choose up to 10 photos. The first photo will be used as the cover.</div>
                                </div>
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label fw-semibold text-secondary" style="font-size: 13px;">Condition</label>
                                        <select name="condition" class="form-select bg-light border-0 py-2" style="border-radius: 10px;">
                                            <option value="">Select condition</option>
                                            <option>Good</option>
                                            <option>Very Good</option>
                                            <option>Fair</option>
                                            <option>With Minor Damage</option>
                                            <option>Needs Cleaning</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label fw-semibold text-secondary" style="font-size: 13px;">Item Location Tag</label>
                                        <input type="text" name="location" list="location-tag-options" class="form-control bg-light border-0 py-2" placeholder="Select or enter a location tag" style="border-radius: 10px;">
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label fw-semibold text-secondary" style="font-size: 13px;">Production Date</label>
                                        <input type="date" name="production_date" class="form-control bg-light border-0 py-2">
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label fw-semibold text-secondary" style="font-size: 13px;">Remarks</label>
                                        <textarea name="remarks" class="form-control bg-light border-0 py-2" rows="2" placeholder="Minor scratches, slight discoloration, or other details" style="border-radius: 10px;"></textarea>
                                    </div>
                                </div>
                                @include('owner.partials.product-set-editor', [
                                    'parentProduct' => null,
                                    'setOptions' => collect(),
                                    'initiallyEnabled' => false,
                                ])
                            </div>
                            
                            <div class="modal-footer bg-light px-4 py-3 border-top">
                                <button type="button" class="btn btn-light px-4 py-2 border fw-semibold text-secondary" data-bs-dismiss="modal" style="border-radius: 10px;">Cancel</button>
                                <button type="submit" class="btn btn-danger px-4 py-2 fw-semibold shadow-sm" style="border-radius: 10px;">Save Product</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Filter Section -->
            <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px;">
                <form method="GET" action="{{ route('owner.product') }}" class="p-3 d-flex gap-2 flex-wrap align-items-center">
                    <div class="search-box flex-grow-1 bg-light px-3 py-2 d-flex align-items-center gap-2" style="border-radius: 10px; min-width:240px;">
                        <i class="fa-solid fa-magnifying-glass text-muted"></i>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search product name or SKU..." style="border:none; background:transparent; outline:none; font-size:13.5px; width:100%;">
                    </div>

                    <select name="category_id" class="form-select form-select-sm bg-light border-0 py-2 px-3" style="width:auto; border-radius:10px; font-size:13px;" onchange="this.form.submit()">
                        <option value="">All Categories</option>
                        @foreach($categories ?? [] as $category)
                            <option value="{{ $category->id }}" {{ request('category_id') == $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>

                    <select name="branch_id" class="form-select form-select-sm bg-light border-0 py-2 px-3" style="width:auto; border-radius:10px; font-size:13px;" onchange="this.form.submit()">
                        <option value="">All Branches</option>
                        @foreach($branches ?? [] as $branch)
                            <option value="{{ $branch->id }}" {{ request('branch_id') == $branch->id ? 'selected' : '' }}>
                                {{ $branch->branch_name }}
                            </option>
                        @endforeach
                    </select>

                    <select name="location_tag" class="form-select form-select-sm bg-light border-0 py-2 px-3" style="width:auto; border-radius:10px; font-size:13px;" onchange="this.form.submit()">
                            <option value="">All Locations</option>
                            @foreach($locationTags as $locationTag)
                                <option value="{{ $locationTag }}" @selected(request('location_tag') === $locationTag)>{{ $locationTag }}</option>
                            @endforeach
                    </select>

                    <select name="selling_option" class="form-select form-select-sm bg-light border-0 py-2 px-3" style="width:auto; border-radius:10px; font-size:13px;" onchange="this.form.submit()">
                            <option value="">Individual and Sets</option>
                            <option value="individual" @selected(request('selling_option') === 'individual')>Individual</option>
                            <option value="set_available" @selected(request('selling_option') === 'set_available')>Set Available</option>
                    </select>

                    @if(request()->anyFilled(['search', 'category_id', 'branch_id', 'location_tag', 'selling_option']))
                        <a href="{{ route('owner.product') }}" class="btn btn-sm btn-light border px-3 py-2 text-secondary fw-semibold" style="border-radius:10px;">Clear Filter</a>
                    @endif
                </form>
            </div>

            <!-- PRODUCT DISPLAY -->
            <div class="card border-0 shadow-sm overflow-hidden" style="border-radius: 14px;">
                
                <!-- DESKTOP VIEW -->
                <div class="table-responsive d-none d-md-block">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="bg-light text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;">
                            <tr>
                                <th class="ps-4 py-3" style="width: 120px;">Image</th>
                                <th class="py-3">Product Info</th>
                                <th class="py-3">Price</th>
                                <th class="py-3">Dates (Added / Sold)</th>
                                <th class="py-3">Remarks & Conditions</th>
                                <th class="pe-4 text-end py-3">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($products ?? [] as $product)
                            @php 
                                $totalStock = $product->inventories->sum('current_stock');
                                $isSoldOut = ($totalStock === 0);
                            @endphp
                            <tr class="{{ $isSoldOut ? 'table-danger bg-opacity-10' : '' }}">
                                
                                <!-- 1. Image -->
                                <td class="ps-4 py-3">
                                    <div class="bg-light rounded-3 overflow-hidden d-flex align-items-center justify-content-center border shadow-xs" style="width: 104px; height: 104px;">
                                        @php
                                            $primaryImage = $product->image ?? collect($product->images)->first()?->image;
                                        @endphp
                                        @if($primaryImage)
                                            <button type="button" class="border-0 p-0 w-100 h-100 bg-transparent" data-bs-toggle="modal" data-bs-target="#viewProductModal{{ $product->id }}" aria-label="View photos for {{ $product->name }}">
                                                <img src="{{ asset('images/products/' . basename($primaryImage)) }}"
                                                     alt="{{ $product->name }}"
                                                     style="width: 100%; height: 100%; object-fit: cover;">
                                            </button>
                                        @else
                                            <i class="fa-solid fa-image fa-xl text-muted" aria-hidden="true"></i>
                                        @endif
                                    </div>
                                </td>

                                <!-- 2. Product Info -->
                                <td>
    <div class="fw-bold {{ $isSoldOut ? 'text-danger text-decoration-line-through' : 'text-dark' }}" style="font-size: 13.5px;">
        {{ $product->name }}
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2 mt-1" style="font-size: 11.5px;">
        <span class="badge bg-light text-dark border px-2 py-0.5 fw-normal" style="font-size: 10.5px; border-radius: 6px;">
            {{ $product->category->name ?? 'Uncategorized' }}
        </span>

        <span class="badge text-bg-light border text-secondary fw-normal" style="font-size: 10.5px; border-radius: 6px;" title="Item location">
            <i class="fa-solid fa-location-dot me-1" aria-hidden="true"></i>{{ $product->locationTag?->name ?? ($product->location ?: 'Location not tagged') }}
        </span>

        <span class="text-success fw-semibold">
            {{ $totalStock }} units in stock
        </span>

        @if($product->sets->isNotEmpty())
            <button type="button"
                    class="btn btn-sm btn-outline-success py-0 px-2"
                    style="font-size: 10.5px; border-radius: 6px;"
                    data-bs-toggle="modal"
                    data-bs-target="#bundleModal-{{ $product->id }}">
                <i class="fa-solid fa-boxes-stacked me-1"></i>Bundle ({{ $product->sets->count() }})
            </button>
        @else
            <span class="badge text-bg-secondary fw-normal" style="font-size: 10.5px; border-radius: 6px;">
                Single Only
            </span>
        @endif
    </div>

    {{-- Hiwalay na Modal para sa Bundle Details & Branch Bundle Availability --}}
    @if($product->sets->isNotEmpty())
        <div class="modal fade" id="bundleModal-{{ $product->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h6 class="modal-title fw-bold">
                            <i class="fa-solid fa-boxes-stacked text-success me-1"></i>
                            Bundle Options — {{ $product->name }}
                        </h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        @foreach($product->sets as $set)
                            <div class="border rounded p-3 {{ !$loop->last ? 'mb-3' : '' }}">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <div class="fw-bold text-dark">{{ $set->name }}</div>
                                        <div class="small text-muted">Requires {{ $set->items_per_bundle }} single pcs per set</div>
                                    </div>
                                    <span class="badge bg-success fs-6">₱{{ number_format($set->price, 2) }}</span>
                                </div>

                                @if(!empty($set->description))
                                    <p class="small text-secondary mt-2 mb-2">{{ $set->description }}</p>
                                @endif

                                <hr class="my-2">
                                <div class="small fw-semibold mb-1">Available Bundles per Branch:</div>
                                @foreach($product->inventories as $inventory)
                                    @php
                                        $availableBundles = intdiv((int) $inventory->current_stock, max(1, (int) $set->items_per_bundle));
                                    @endphp
                                    <div class="d-flex justify-content-between small py-0.5">
                                        <span>{{ $inventory->branch?->branch_name ?? 'Branch' }} ({{ (int) $inventory->current_stock }} pcs)</span>
                                        @if($availableBundles > 0)
                                            <span class="text-success fw-bold">{{ $availableBundles }} {{ Str::plural('set', $availableBundles) }} available</span>
                                        @else
                                            <span class="text-danger">0 sets (Single only)</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @endif
</td>

                                <!-- 3. Price -->
                                <td>
    <div class="text-muted" style="font-size: 11.5px;">
        <span class="text-secondary">Supplier:</span> ₱{{ number_format($product->supplier_price ?? 0, 2) }}
    </div>
    <div class="fw-bold text-danger" style="font-size: 13.5px;">
        <span>Single:</span> ₱{{ number_format($product->sale_price ?? $product->price, 2) }}
    </div>
</td>

                                <!-- 4. Dates Added, Date Sold -->
                                <td style="font-size: 11px;" class="text-muted">
                                    <div><b>Production:</b> {{ $product->production_date?->format('M d, Y') ?? 'Not recorded' }}</div>
                                    <div><b>Added:</b> {{ optional($product->created_at)->format('M d, Y') ?? 'N/A' }}</div>
                                    <div><b>Last Sold:</b> {{ $product->last_sold_at ? \Carbon\Carbon::parse($product->last_sold_at)->format('M d, Y') : 'Never' }}</div>
                                </td>

                                <!-- 5. Remarks and Conditions -->
                                <td>
                                    <span class="text-secondary" style="font-size: 12px;">{{ $product->remarks ?? 'N/A' }}</span>
                                </td>

                                <!-- 6. Actions -->
                                <td class="pe-4 text-end">
                                    <div class="d-flex justify-content-end gap-1">
                                        <a href="{{ route('owner.product-sets.index', $product) }}" class="btn btn-sm btn-danger px-2.5 py-1.5" title="View or manage bundles" style="border-radius: 8px;">
                                            <i class="fa-solid fa-boxes-stacked me-1" aria-hidden="true"></i> Bundle
                                        </a>
                                        <button type="button" class="btn btn-sm btn-light border shadow-xs px-2.5 py-1.5 text-secondary" data-bs-toggle="modal" data-bs-target="#viewProductModal{{ $product->id }}" title="View Info" style="border-radius: 8px;">
                                            <i class="fa-solid fa-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-light border shadow-xs px-2.5 py-1.5 text-primary" data-bs-toggle="modal" data-bs-target="#editProductModal{{ $product->id }}" title="Edit Product" style="border-radius: 8px;">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <div class="modal fade" id="editProductModal{{ $product->id }}" tabindex="-1" aria-labelledby="editProductModalLabel{{ $product->id }}" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered modal-lg">
                                    <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
                                        <div class="modal-header bg-light px-4 py-3 border-bottom">
                                            <h5 class="modal-title fw-bold text-dark" id="editProductModalLabel{{ $product->id }}">Edit Product</h5>
                                            <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <form action="{{ route('owner.product.update', $product->id) }}" method="POST" enctype="multipart/form-data">
                                            @csrf
                                            @method('PUT')
                                            <div class="modal-body p-4">
                                                <div class="row">
                                                    <div class="col-md-5 mb-3">
                                                        <label class="form-label fw-semibold text-secondary" style="font-size: 13px;">Product Name</label>
                                                        <input type="text" name="name" value="{{ $product->name }}" class="form-control bg-light border-0 py-2" required style="border-radius: 10px;">
                                                    </div>
                                                    <div class="col-md-4 mb-3">
                                                        <label class="form-label fw-semibold text-secondary" style="font-size: 13px;">Item Location Tag</label>
                                                        <input type="text" name="location" value="{{ $product->locationTag?->name ?? $product->location }}" list="location-tag-options" class="form-control bg-light border-0 py-2" placeholder="Select or enter a location tag" style="border-radius: 10px;">
                                                    </div>
                                                    <div class="col-md-3 mb-3">
                                                        <label class="form-label fw-semibold text-secondary" style="font-size: 13px;">Production Date</label>
                                                        <input type="date" name="production_date" value="{{ $product->production_date?->format('Y-m-d') }}" class="form-control bg-light border-0 py-2">
                                                    </div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label fw-semibold text-secondary" style="font-size: 13px;">Category</label>
                                                        <select name="category_id" class="form-select bg-light border-0 py-2" required style="border-radius: 10px;" data-product-category>
                                                            @foreach($categories ?? [] as $category)
                                                                <option value="{{ $category->id }}" data-category-name="{{ $category->name }}" {{ (string) $product->category_id === (string) $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div class="col-md-3 mb-3">
                                                        <label class="form-label fw-semibold text-secondary" style="font-size: 13px;">Supplier Price (₱)</label>
                                                        <input type="number" step="0.01" min="0" name="supplier_price" value="{{ $product->supplier_price }}" class="form-control bg-light border-0 py-2" required style="border-radius: 10px;">
                                                    </div>
                                                    <div class="col-md-3 mb-3">
                                                        <label class="form-label fw-semibold text-secondary" style="font-size: 13px;">Sale Price (₱)</label>
                                                        <input type="number" step="0.01" min="0" name="sale_price" value="{{ $product->sale_price ?? $product->price }}" class="form-control bg-light border-0 py-2" required style="border-radius: 10px;">
                                                    </div>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold text-secondary" style="font-size: 13px;">Stock by Branch</label>
                                                    <div class="row">
                                                        @foreach($branches as $branch)
                                                            @php $branchInventory = $product->inventories->firstWhere('branch_id', $branch->id); @endphp
                                                            <div class="col-md-4 mb-3">
                                                                <label class="form-label text-secondary" style="font-size: 12px;">{{ $branch->branch_name }}</label>
                                                                <input type="number" name="stock[{{ $branch->id }}]" min="0" step="1" value="{{ $branchInventory?->current_stock ?? 0 }}" class="form-control bg-light border-0 py-2" required aria-label="Stock quantity for {{ $branch->branch_name }}">
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold text-secondary" style="font-size: 13px;">Add Product Photos</label>
                                                    <input type="file" name="images[]" class="form-control bg-light border-0 py-2" accept="image/*" multiple style="border-radius: 10px;">
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-4 mb-3">
                                                        <label class="form-label fw-semibold text-secondary" style="font-size: 13px;">Replace Cover Image</label>
                                                        <input type="file" name="image" class="form-control bg-light border-0 py-2" accept="image/*" style="border-radius: 10px;">
                                                    </div>
                                                    <div class="col-md-4 mb-3">
                                                        <label class="form-label fw-semibold text-secondary" style="font-size: 13px;">Condition</label>
                                                        <select name="condition" class="form-select bg-light border-0 py-2" style="border-radius: 10px;">
                                                            <option value="">Select condition</option>
                                                            @foreach(['Good', 'Very Good', 'Fair', 'With Minor Damage', 'Needs Cleaning'] as $condition)
                                                                <option value="{{ $condition }}" {{ $product->condition === $condition ? 'selected' : '' }}>{{ $condition }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                </div>
                                                <div>
                                                    <label class="form-label fw-semibold text-secondary" style="font-size: 13px;">Remarks</label>
                                                    <textarea name="remarks" class="form-control bg-light border-0 py-2" rows="2" style="border-radius: 10px;">{{ $product->remarks }}</textarea>
                                                </div>
                                                @include('owner.partials.product-set-editor', [
                                                    'parentProduct' => $product,
                                                    'setOptions' => $product->sets,
                                                    'initiallyEnabled' => $product->sets->isNotEmpty(),
                                                ])
                                            </div>
                                            <div class="modal-footer bg-light px-4 py-3 border-top">
                                                <button type="button" class="btn btn-light px-4 py-2 border fw-semibold text-secondary" data-bs-dismiss="modal" style="border-radius: 10px;">Cancel</button>
                                                <button type="submit" class="btn btn-danger px-4 py-2 fw-semibold shadow-sm" style="border-radius: 10px;">Save Changes</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="fa-solid fa-box-open fa-2x mb-2 text-black-50"></i>
                                    <p class="mb-0">No products added yet.</p>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- MOBILE VIEW -->
                <div class="d-block d-md-none p-3 bg-light">
                    <div class="row g-2">
                        @forelse($products ?? [] as $product)
                        <div class="col-6">
                            <div class="card border-0 shadow-xs rounded-3 p-2.5 bg-white h-100 position-relative d-flex flex-column" style="border-radius: 12px;">
                                @php
                                    $totalStock = $product->inventories->sum('current_stock');
                                    $isSoldOut = $totalStock === 0;
                                @endphp
                                
                                <!-- Image Container -->
                                <button type="button" class="bg-light rounded-3 overflow-hidden mb-2 d-flex align-items-center justify-content-center border-0 p-0 w-100" style="height: 160px; cursor: pointer;" data-bs-toggle="modal" data-bs-target="#viewProductModal{{ $product->id }}" aria-label="View photos for {{ $product->name }}">
                                    @php $mobileImg = $product->image ?? collect($product->images)->first()?->image; @endphp
                                    @if($mobileImg)
                                        <img src="{{ asset('images/products/' . basename($mobileImg)) }}"
                                             alt="{{ $product->name }}"
                                            style="width: 100%; height: 100%; object-fit: cover;">
                                    @else
                                        <i class="fa-solid fa-image fa-2x text-muted" aria-hidden="true"></i>
                                    @endif
                                </button>

                                <h6 class="fw-bold text-dark mb-0 text-truncate" style="font-size: 12.5px;">{{ $product->name }}</h6>
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <span class="text-muted" style="font-size: 10.5px;">{{ $product->category->name ?? 'Uncategorized' }}</span>
                                    <span class="text-muted fw-semibold" style="font-size: 10.5px;">{{ $totalStock }} units</span>
                                </div>
                                <div class="d-flex flex-wrap gap-1 mb-2">
                                    <span class="badge text-bg-light border text-secondary fw-normal">{{ $product->locationTag?->name ?? ($product->location ?: 'Location not tagged') }}</span>
                                    <span class="badge {{ $product->sets->isNotEmpty() ? 'text-bg-success' : 'text-bg-secondary' }} fw-normal">
                                        {{ $product->sets->isNotEmpty() ? 'Set Available' : 'Individual' }}
                                    </span>
                                </div>
                                <div class="small text-muted mb-2">
                                    @foreach($product->inventories as $inventory)
                                        <div>{{ $inventory->branch?->branch_name ?? 'Branch' }}: {{ (int) $inventory->current_stock }} singles
                                            @foreach($product->sets as $set)
                                                <span class="text-success">{{ $set->name }} {{ intdiv((int) $inventory->current_stock, max(1, $set->items_per_bundle)) }} bundles</span>
                                            @endforeach
                                        </div>
                                    @endforeach
                                </div>
                                <div class="d-flex justify-content-between align-items-center mt-auto pt-2 border-top">
                                    <div>
                                        <span class="d-block fw-bold text-danger" style="font-size: 13px;">Single ₱{{ number_format($product->sale_price ?? $product->price, 2) }}</span>
                                        @if($product->sets->isNotEmpty())
                                            <span class="d-block small text-success">Bundle from ₱{{ number_format($product->sets->min('set_price'), 2) }}</span>
                                        @endif
                                    </div>
                                    <a class="btn btn-sm btn-danger px-2 py-1" href="{{ route('owner.product-sets.index', $product) }}" style="font-size: 10px; border-radius: 6px;">Bundle</a>
                                </div>
                            </div>
                        </div>
                        @empty
                        <div class="col-12 text-center py-5 text-muted bg-white rounded-3">
                            <i class="fa-solid fa-box-open fa-2x mb-2 text-black-50"></i>
                            <p class="mb-0">No products added yet.</p>
                        </div>
                        @endforelse
                    </div>
                </div>

            </div> <!-- End Product Display Card -->

            @if($products instanceof \Illuminate\Contracts\Pagination\Paginator || $products instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
                <div class="d-flex justify-content-center mt-4">
                    {{ $products->links() }}
                </div>
            @endif

            <!-- VIEW PRODUCT MODAL LOOP WITH PRODUCT IMAGES DATA -->
            @foreach($products ?? [] as $product)
            <div class="modal fade" id="viewProductModal{{ $product->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
                    <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
                        <div class="modal-header bg-light border-bottom px-4 py-3">
                            <h5 class="modal-title fw-bold text-dark d-flex align-items-center gap-2">
                                <i class="fa-solid fa-box-archive text-danger"></i> Product Details
                            </h5>
                            <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        
                        <div class="modal-body p-4">
                            <div class="row align-items-start g-4">
                                <!-- Left Column: Image & Thumbnails Gallery -->
                                <div class="col-md-5 text-center">
                                    @php
                                        $totalStock = $product->inventories->sum('current_stock');
                                        $galleryImages = collect([$product->image])
                                            ->filter()
                                            ->merge(collect($product->images)->pluck('image'))
                                            ->unique()
                                            ->values();
                                        $viewImg = $galleryImages->first();
                                    @endphp
                                    @if($galleryImages->isNotEmpty())
                                        <div id="productGallery{{ $product->id }}" class="carousel slide bg-light rounded-3 overflow-hidden border shadow-xs" data-bs-interval="false" data-product-image-gallery aria-label="{{ $product->name }} photo gallery">
                                            <div class="carousel-inner">
                                                @foreach($galleryImages as $imageIndex => $image)
                                                    <div class="carousel-item {{ $imageIndex === 0 ? 'active' : '' }}">
                                                        <div class="product-image-zoom-viewport position-relative overflow-hidden"
                                                             data-product-image-viewport
                                                             style="height: min(70vh, 700px); touch-action: none; user-select: none; cursor: zoom-in;">
                                                            <img src="{{ asset('images/products/' . basename($image)) }}"
                                                                 alt="{{ $product->name }} photo {{ $imageIndex + 1 }}"
                                                                 class="d-block w-100"
                                                                 data-product-image-zoom
                                                                 role="button"
                                                                 tabindex="0"
                                                                 aria-label="Zoom and inspect {{ $product->name }} photo {{ $imageIndex + 1 }}"
                                                                 draggable="false"
                                                                 style="height: 100%; object-fit: contain; transform: translate3d(0, 0, 0) scale(1); transform-origin: center; transition: transform .14s ease;">
                                                        </div>
                                                    </div>
                                                @endforeach
                                                <div class="position-absolute top-0 end-0 d-flex gap-1 p-2" style="z-index: 5;" aria-label="Image zoom controls">
                                                    <button type="button" class="btn btn-sm btn-light border shadow-sm" data-product-zoom-action="out" title="Zoom out" aria-label="Zoom out">
                                                        <i class="fa-solid fa-minus" aria-hidden="true"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-light border shadow-sm" data-product-zoom-action="in" title="Zoom in" aria-label="Zoom in">
                                                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-light border shadow-sm" data-product-zoom-action="reset" title="Reset view" aria-label="Reset image view">
                                                        <i class="fa-solid fa-arrows-rotate" aria-hidden="true"></i>
                                                    </button>
                                                </div>
                                            </div>
                                            @if($galleryImages->count() > 1)
                                                <button class="carousel-control-prev" type="button" data-bs-target="#productGallery{{ $product->id }}" data-bs-slide="prev" aria-label="Previous photo">
                                                    <span class="carousel-control-prev-icon" aria-hidden="true" style="filter: invert(1);"></span>
                                                </button>
                                                <button class="carousel-control-next" type="button" data-bs-target="#productGallery{{ $product->id }}" data-bs-slide="next" aria-label="Next photo">
                                                    <span class="carousel-control-next-icon" aria-hidden="true" style="filter: invert(1);"></span>
                                                </button>
                                            @endif
                                        </div>
                                    @else
                                        <div class="bg-light rounded-3 border d-flex align-items-center justify-content-center" style="height: 300px;">
                                            <i class="fa-solid fa-image fa-3x text-muted" aria-hidden="true"></i>
                                        </div>
                                    @endif
                                </div>

                                <!-- Right Column: Product Info -->
                                <div class="col-md-7">
                                    <h4 class="fw-bold text-dark mb-1">{{ $product->name }}</h4>
                                    <p class="text-muted mb-2 font-monospace" style="font-size: 12.5px;"><b>SKU:</b> {{ $product->sku }}</p>
                                    
                                    <div class="mb-3">
                                        <span class="badge bg-light text-dark border px-2 py-1 fw-semibold" style="border-radius: 6px;">
                                            {{ $product->category->name ?? 'Uncategorized' }}
                                        </span>
                                    </div>

                                    <div class="bg-light p-3 rounded-3 border mb-3">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="text-secondary" style="font-size: 12px;">Single Price:</span>
                                            <span class="text-danger fw-bold fs-5">₱{{ number_format($product->sale_price ?? $product->price, 2) }}</span>
                                        </div>
                                        @if($product->sets->isNotEmpty())
                                            <div class="small text-success fw-semibold mb-3">
                                                Bundle price from ₱{{ number_format($product->sets->min('set_price'), 2) }}
                                            </div>
                                        @endif
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="text-secondary" style="font-size: 12px;">Supplier Price:</span>
                                            <span class="text-dark fw-semibold" style="font-size: 13px;">₱{{ number_format($product->supplier_price ?? 0, 2) }}</span>
                                        </div>
                                        @foreach($product->sets as $set)
                                            <div class="d-flex justify-content-between align-items-center small mt-1">
                                                <span class="text-secondary">{{ $set->name }} ({{ $set->items_per_bundle }} pcs):</span>
                                                <span class="text-success fw-semibold">₱{{ number_format($set->set_price, 2) }}</span>
                                            </div>
                                        @endforeach
                                    </div>

                                    <div class="row g-2 mb-3" style="font-size: 12.5px;">
                                        <div class="col-6">
                                            <span class="text-muted d-block">Condition</span>
                                            <span class="fw-semibold text-dark">{{ $product->condition ?? 'Not specified' }}</span>
                                        </div>
                                        <div class="col-6">
                                            <span class="text-muted d-block">Total Stock</span>
                                            <span class="fw-semibold text-dark">{{ $totalStock }} units</span>
                                        </div>
                                        <div class="col-12 mt-2">
                                            <span class="text-muted d-block">Remarks</span>
                                            <span class="text-dark">{{ $product->remarks ?? 'None' }}</span>
                                        </div>
                                    </div>

                                    <div class="text-muted border-top pt-2 mb-3" style="font-size: 11px;">
                                        <div><b>Added Date:</b> {{ optional($product->created_at)->format('M d, Y') }}</div>
                                        <div><b>Production Date:</b> {{ $product->production_date?->format('M d, Y') ?? 'Not recorded' }}</div>
                                        <div><b>Location Tag:</b> {{ $product->locationTag?->name ?? ($product->location ?: 'Location not tagged') }}</div>
                                        <div><b>Last Sold:</b> {{ $product->last_sold_at ? \Carbon\Carbon::parse($product->last_sold_at)->format('M d, Y') : 'Not yet sold' }}</div>
                                    </div>
                                    @if($product->sets->isNotEmpty())
                                        <div class="border-top pt-3">
                                            <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                                <h6 class="fw-bold mb-0">Linked set options</h6>
                                                <a href="{{ route('owner.product-sets.index', $product) }}" class="btn btn-sm btn-danger">
                                                    View Bundles / Sets
                                                </a>
                                            </div>
                                            @forelse($product->sets as $set)
                                                <div class="small d-flex justify-content-between gap-2 py-1">
                                                    <span>{{ $set->name }}{{ $set->description ? ' · ' . $set->description : '' }}</span>
                                                    <strong class="text-danger">₱{{ number_format($set->set_price, 2) }}</strong>
                                                </div>
                                            @empty
                                                <p class="small text-muted mb-0">No set options yet. Edit this product or use Sets to add one.</p>
                                            @endforelse
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Stock Per Branch Section -->
                            <div class="mt-4 bg-light p-3 rounded-3 border">
                                <h6 class="fw-bold mb-2 text-dark d-flex align-items-center gap-2" style="font-size: 13px;">
                                    <i class="fa-solid fa-store text-danger"></i> Stock per Branch:
                                </h6>
                                <div class="row g-2 text-secondary" style="font-size: 12.5px;">
                                    @forelse($product->inventories ?? [] as $inv)
                                        <div class="col-md-4">
                                            <div class="bg-white p-2 rounded border shadow-xs d-flex justify-content-between align-items-center">
                                                    <span>{{ $inv->branch->branch_name ?? 'Branch' }}:</span>
                                                    <b class="badge bg-light text-dark border">{{ $inv->current_stock }} singles</b>
                                            </div>
                                                @foreach($product->sets as $set)
                                                    <div class="small text-success mt-1">
                                                        {{ $set->name }}: {{ intdiv((int) $inv->current_stock, max(1, $set->items_per_bundle)) }} bundles available
                                                    </div>
                                                @endforeach
                                        </div>
                                    @empty
                                        <div class="col-12 text-muted italic" style="font-size: 12px;">No branch inventory data recorded.</div>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

            <!-- Image list array generator at JS data injector -->
            @php
                $imagesList = $galleryImages
                    ->map(fn ($image) => asset('images/products/' . basename($image)))
                    ->values()
                    ->all();
            @endphp

            <script>
                window.productImagesData = window.productImagesData || {};
                window.productImagesData[{{ $product->id }}] = @json($imagesList);
            </script>
            @endforeach

        </div>
    </div>

    <!-- Isang beses lang i-load ang hiwalay na JS file dito -->
    <script src="{{ asset('js/product-slider.js') }}"></script>
    <script src="{{ asset('js/product-sets.js') }}"></script>
    <script>
        (() => {
            const minZoom = 1;
            const maxZoom = 4;
            const views = new WeakMap();
            const clamp = (value, min, max) => Math.min(Math.max(value, min), max);

            const createView = viewport => {
                const image = viewport.querySelector('[data-product-image-zoom]');
                const state = {
                    scale: minZoom,
                    x: 0,
                    y: 0,
                    dragging: false,
                    moved: false,
                    suppressClick: false,
                    pointerId: null,
                    startX: 0,
                    startY: 0,
                    startPanX: 0,
                    startPanY: 0
                };

                const bounds = () => {
                    const rect = viewport.getBoundingClientRect();
                    const naturalWidth = image.naturalWidth || rect.width;
                    const naturalHeight = image.naturalHeight || rect.height;
                    const fit = Math.min(rect.width / naturalWidth, rect.height / naturalHeight);
                    return {
                        width: naturalWidth * fit,
                        height: naturalHeight * fit,
                        viewportWidth: rect.width,
                        viewportHeight: rect.height
                    };
                };

                const render = () => {
                    if (state.scale === minZoom) {
                        state.x = 0;
                        state.y = 0;
                    } else {
                        const size = bounds();
                        const maxX = Math.max(0, (size.width * state.scale - size.viewportWidth) / 2);
                        const maxY = Math.max(0, (size.height * state.scale - size.viewportHeight) / 2);
                        state.x = clamp(state.x, -maxX, maxX);
                        state.y = clamp(state.y, -maxY, maxY);
                    }

                    image.style.transform = `translate3d(${state.x}px, ${state.y}px, 0) scale(${state.scale})`;
                    viewport.style.cursor = state.dragging ? 'grabbing' : (state.scale > minZoom ? 'grab' : 'zoom-in');
                };

                const zoomTo = (scale, anchorX, anchorY) => {
                    const nextScale = clamp(scale, minZoom, maxZoom);
                    if (nextScale === minZoom) {
                        state.scale = minZoom;
                        state.x = 0;
                        state.y = 0;
                    } else {
                        const ratio = nextScale / state.scale;
                        state.x = anchorX - (anchorX - state.x) * ratio;
                        state.y = anchorY - (anchorY - state.y) * ratio;
                        state.scale = nextScale;
                    }
                    render();
                };

                const reset = () => {
                    if (state.pointerId !== null && viewport.hasPointerCapture(state.pointerId)) {
                        viewport.releasePointerCapture(state.pointerId);
                    }
                    state.scale = minZoom;
                    state.x = 0;
                    state.y = 0;
                    state.dragging = false;
                    state.pointerId = null;
                    image.style.transition = 'transform .14s ease';
                    render();
                };

                const zoomAtPointer = (scale, clientX, clientY) => {
                    const rect = viewport.getBoundingClientRect();
                    zoomTo(scale, clientX - rect.left - rect.width / 2, clientY - rect.top - rect.height / 2);
                };

                viewport.addEventListener('pointerdown', event => {
                    if (state.scale <= minZoom || event.button !== 0) return;
                    state.dragging = true;
                    state.moved = false;
                    state.pointerId = event.pointerId;
                    state.startX = event.clientX;
                    state.startY = event.clientY;
                    state.startPanX = state.x;
                    state.startPanY = state.y;
                    image.style.transition = 'none';
                    viewport.setPointerCapture(event.pointerId);
                    event.preventDefault();
                    event.stopPropagation();
                    render();
                });

                viewport.addEventListener('pointermove', event => {
                    if (!state.dragging || event.pointerId !== state.pointerId) return;
                    const deltaX = event.clientX - state.startX;
                    const deltaY = event.clientY - state.startY;
                    if (Math.abs(deltaX) > 3 || Math.abs(deltaY) > 3) state.moved = true;
                    state.x = state.startPanX + deltaX;
                    state.y = state.startPanY + deltaY;
                    event.preventDefault();
                    render();
                });

                const finishDrag = event => {
                    if (!state.dragging || event.pointerId !== state.pointerId) return;
                    state.dragging = false;
                    state.suppressClick = state.moved;
                    state.pointerId = null;
                    image.style.transition = 'transform .14s ease';
                    render();
                    window.setTimeout(() => {
                        state.suppressClick = false;
                    }, 0);
                };

                viewport.addEventListener('pointerup', finishDrag);
                viewport.addEventListener('pointercancel', finishDrag);
                viewport.addEventListener('lostpointercapture', finishDrag);
                viewport.addEventListener('click', event => {
                    if (state.suppressClick) {
                        event.preventDefault();
                        event.stopPropagation();
                        state.suppressClick = false;
                        return;
                    }
                    if (state.scale === minZoom) {
                        zoomAtPointer(1.7, event.clientX, event.clientY);
                    } else {
                        reset();
                    }
                });
                viewport.addEventListener('wheel', event => {
                    event.preventDefault();
                    event.stopPropagation();
                    zoomAtPointer(state.scale * Math.exp(-event.deltaY * 0.0015), event.clientX, event.clientY);
                }, { passive: false });

                image.addEventListener('keydown', event => {
                    if (event.key !== 'Enter' && event.key !== ' ') return;
                    event.preventDefault();
                    if (state.scale === minZoom) {
                        zoomTo(1.7, 0, 0);
                    } else {
                        reset();
                    }
                });

                views.set(viewport, {
                    reset,
                    zoom: direction => zoomTo(state.scale * direction, 0, 0),
                    refresh: render
                });
                render();
            };

            document.querySelectorAll('[data-product-image-viewport]').forEach(createView);

            document.querySelectorAll('[data-product-image-gallery]').forEach(gallery => {
                gallery.addEventListener('click', event => {
                    const button = event.target.closest('[data-product-zoom-action]');
                    if (!button) return;
                    event.preventDefault();
                    event.stopPropagation();
                    const viewport = gallery.querySelector('.carousel-item.active [data-product-image-viewport]');
                    const view = viewport && views.get(viewport);
                    if (!view) return;
                    const action = button.dataset.productZoomAction;
                    if (action === 'reset') view.reset();
                    else if (action === 'in') view.zoom(1.25);
                    else if (action === 'out') view.zoom(1 / 1.25);
                });

                gallery.addEventListener('slide.bs.carousel', () => {
                    gallery.querySelectorAll('[data-product-image-viewport]').forEach(viewport => {
                        const view = views.get(viewport);
                        if (view) view.reset();
                    });
                });
            });

            document.querySelectorAll('.modal').forEach(modal => {
                ['show.bs.modal', 'hidden.bs.modal'].forEach(eventName => {
                    modal.addEventListener(eventName, () => {
                        modal.querySelectorAll('[data-product-image-viewport]').forEach(viewport => {
                            const view = views.get(viewport);
                            if (view) view.reset();
                        });
                    });
                });
            });

            window.addEventListener('resize', () => {
                document.querySelectorAll('[data-product-image-viewport]').forEach(viewport => {
                    const view = views.get(viewport);
                    if (view) view.refresh();
                });
            });
        })();
    </script>
@endsection