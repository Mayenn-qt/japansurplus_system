@extends('layouts.app')

@section('title', 'Product Catalog - Ohaiyo Japan Surplus')

@section('content')
    <style>
        .staff-catalog-pagination .page-link {
            color: #6c757d;
        }

        .staff-catalog-pagination .page-link:hover,
        .staff-catalog-pagination .page-link:focus {
            color: #495057;
            background-color: #f1f3f5;
            border-color: #dee2e6;
            box-shadow: 0 0 0 0.25rem rgba(108, 117, 125, 0.2);
        }

        .staff-catalog-pagination .page-item.active .page-link {
            color: #fff;
            background-color: #6c757d;
            border-color: #6c757d;
        }

        .staff-catalog-pagination .page-item.disabled .page-link {
            color: #adb5bd;
        }
    </style>

    <div class="container-fluid px-0">
        <div class="mb-4">
            <h1 class="h4 fw-bold mb-1">Product Catalog</h1>
            <p class="text-muted mb-0">Browse product details and check availability at your branch.</p>
        </div>

        <form method="GET" action="{{ route('staff.products.index') }}" class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-4">
                        <label for="product-search" class="form-label small fw-semibold">Product name or SKU</label>
                        <input
                            id="product-search"
                            type="search"
                            name="search"
                            value="{{ request('search') }}"
                            class="form-control"
                            placeholder="Search products or SKU..."
                        >
                    </div>
                    <div class="col-12 col-md-2">
                        <label for="product-category" class="form-label small fw-semibold">Category</label>
                        <select id="product-category" name="category_id" class="form-select" onchange="this.form.requestSubmit()">
                            <option value="">All categories</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-3">
                        <label for="product-location" class="form-label small fw-semibold">Item location tag</label>
                        <select id="product-location" name="location" class="form-select" onchange="this.form.requestSubmit()">
                            <option value="">All locations</option>
                            @foreach($locationTags as $locationTag)
                                <option value="{{ $locationTag }}" @selected(request('location') === $locationTag)>{{ $locationTag }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-2">
                        <label for="product-selling-option" class="form-label small fw-semibold">Selling option</label>
                        <select id="product-selling-option" name="selling_option" class="form-select" onchange="this.form.requestSubmit()">
                            <option value="">All options</option>
                            <option value="individual" @selected(request('selling_option') === 'individual')>Individual</option>
                            <option value="set_available" @selected(request('selling_option') === 'set_available')>Set available</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-1 d-grid">
                        <button type="submit" class="btn btn-danger" aria-label="Apply product filters">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                @if(request()->anyFilled(['search', 'category_id', 'location', 'selling_option']))
                    <div class="mt-3">
                        <a href="{{ route('staff.products.index') }}" class="small text-decoration-none">Clear filters</a>
                    </div>
                @endif
            </div>
        </form>

        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xl-4 g-3">
            @forelse($products as $product)
                @php
                    $primaryImage = $product->image ?: $product->images->first()?->image;
                    $galleryImages = collect();
                    if ($product->image) {
                        $galleryImages->push($product->image);
                    }
                    foreach ($product->images as $productImage) {
                        $galleryImages->push($productImage->image);
                    }
                    $inspectionImageUrls = $galleryImages
                        ->map(fn ($imagePath) => asset('images/products/' . basename($imagePath)))
                        ->unique()
                        ->values()
                        ->all();
                    $inspectionImagesJson = json_encode($inspectionImageUrls, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG);
                    $inspectionCondition = $product->condition ?: 'Not specified';
                    $inspectionRemarks = $product->remarks ?: 'No additional notes.';
                    $currentStock = (int) $product->inventories->sum('current_stock');
                    $detailModalId = 'product-details-' . $product->id;
                @endphp
                <div class="col">
                    <article class="card h-100 border-0 shadow-sm overflow-hidden">
                        <button
                            type="button"
                            class="ratio ratio-4x3 bg-light border-0 p-0 {{ $primaryImage ? 'image-inspection-trigger' : '' }}"
                            data-bs-toggle="modal"
                            data-bs-target="{{ $primaryImage ? '#imageInspectionModal' : '#' . $detailModalId }}"
                            @if($primaryImage)
                                data-image-inspection-trigger
                                data-image-inspection-title="{{ $product->name }}"
                                data-image-inspection-condition="{{ $inspectionCondition }}"
                                data-image-inspection-remarks="{{ $inspectionRemarks }}"
                                data-image-inspection-images="{{ $inspectionImagesJson }}"
                            @endif
                            aria-label="{{ $primaryImage ? 'Inspect photos and condition of ' . $product->name : 'View photos for ' . $product->name }}"
                        >
                            @if($primaryImage)
                                <img
                                    src="{{ asset('images/products/' . basename($primaryImage)) }}"
                                    alt="{{ $product->name }}"
                                    class="w-100 h-100 object-fit-cover"
                                >
                                <span class="image-inspection-indicator" aria-hidden="true">
                                    <i class="fa-solid fa-magnifying-glass-plus"></i>
                                </span>
                            @else
                                <div class="d-flex align-items-center justify-content-center text-secondary">
                                    <i class="fa-regular fa-image fa-2x" aria-hidden="true"></i>
                                    <span class="visually-hidden">No product photo available</span>
                                </div>
                            @endif
                        </button>
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <h2 class="h6 fw-bold mb-0">{{ $product->name }}</h2>
                                <span class="badge {{ $currentStock > 0 ? 'text-bg-secondary' : 'text-bg-danger' }} flex-shrink-0">
                                    {{ $currentStock }} in stock
                                </span>
                            </div>
                            <p class="small text-muted mb-2">{{ $product->category?->name ?? 'Uncategorized' }}</p>
                            <div class="d-flex flex-wrap gap-1 mb-2">
                                <span class="badge text-bg-light border text-secondary fw-normal"><i class="fa-solid fa-location-dot me-1" aria-hidden="true"></i>{{ $product->locationTag?->name ?? ($product->location ?: 'Location not tagged') }}</span>
                                <span class="badge {{ $product->sets->isNotEmpty() ? 'text-bg-success' : 'text-bg-secondary' }} fw-normal">
                                    {{ $product->sets->isNotEmpty() ? 'Set Available' : 'Individual' }}
                                </span>
                            </div>
                            <p class="fw-bold text-danger mb-1">Single ₱{{ number_format($product->sale_price ?? $product->price, 2) }}</p>
                            @if($product->sets->isNotEmpty())
                                <div class="small text-success fw-semibold mb-3">
                                    @foreach($product->sets as $set)
                                        <div>{{ $set->name }} ({{ $set->items_per_bundle }} pcs): ₱{{ number_format($set->set_price, 2) }} · {{ intdiv($currentStock, max(1, $set->items_per_bundle)) }} bundles available</div>
                                    @endforeach
                                </div>
                            @else
                                <div class="mb-3"></div>
                            @endif
                            <div class="d-flex gap-2 mt-auto">
                                <button type="button" class="btn btn-outline-secondary flex-fill" data-bs-toggle="modal" data-bs-target="#{{ $detailModalId }}">Details</button>
                                <a href="{{ route('staff.product-sets.index', $product) }}" class="btn btn-danger flex-fill">Bundle</a>
                            </div>
                        </div>
                    </article>
                </div>

                <div class="modal fade" id="{{ $detailModalId }}" tabindex="-1" aria-labelledby="{{ $detailModalId }}-label" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
                        <div class="modal-content border-0 shadow">
                            <div class="modal-header">
                                <h2 class="modal-title fs-5 fw-bold" id="{{ $detailModalId }}-label">{{ $product->name }}</h2>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="row g-4">
                                    <div class="col-md-6">
                                        @if($galleryImages->isNotEmpty())
                                            <div id="product-gallery-{{ $product->id }}" class="carousel slide rounded bg-light overflow-hidden" data-bs-interval="false" aria-label="{{ $product->name }} photo gallery">
                                                <div class="carousel-inner">
                                                    @foreach($galleryImages as $imageIndex => $imagePath)
                                                        <div class="carousel-item {{ $imageIndex === 0 ? 'active' : '' }}">
                                                            <img
                                                                src="{{ asset('images/products/' . basename($imagePath)) }}"
                                                                alt="{{ $product->name }} photo {{ $imageIndex + 1 }}"
                                                                class="d-block w-100"
                                                                data-image-inspection-trigger
                                                                data-image-inspection-title="{{ $product->name }}"
                                                                data-image-inspection-condition="{{ $inspectionCondition }}"
                                                                data-image-inspection-remarks="{{ $inspectionRemarks }}"
                                                                data-image-inspection-images="{{ $inspectionImagesJson }}"
                                                                style="height: min(70vh, 700px); object-fit: contain; padding: 12px; cursor: zoom-in; transition: transform .2s ease;"
                                                            >
                                                        </div>
                                                    @endforeach
                                                </div>
                                                @if($galleryImages->count() > 1)
                                                    <button class="carousel-control-prev" type="button" data-bs-target="#product-gallery-{{ $product->id }}" data-bs-slide="prev" aria-label="Previous photo">
                                                        <span class="carousel-control-prev-icon" aria-hidden="true" style="filter: invert(1);"></span>
                                                    </button>
                                                    <button class="carousel-control-next" type="button" data-bs-target="#product-gallery-{{ $product->id }}" data-bs-slide="next" aria-label="Next photo">
                                                        <span class="carousel-control-next-icon" aria-hidden="true" style="filter: invert(1);"></span>
                                                    </button>
                                                @endif
                                            </div>
                                        @else
                                            <div class="ratio ratio-4x3 rounded bg-light overflow-hidden d-flex align-items-center justify-content-center text-secondary">
                                                <i class="fa-regular fa-image fa-3x" aria-hidden="true"></i>
                                                <span class="visually-hidden">No product photo available</span>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="col-md-6">
                                        <dl class="row mb-0">
                                            <dt class="col-5 text-muted fw-normal">Category</dt>
                                            <dd class="col-7">{{ $product->category?->name ?? 'Uncategorized' }}</dd>

                                            <dt class="col-5 text-muted fw-normal">Storage location</dt>
                                            <dd class="col-7">{{ $product->locationTag?->name ?? ($product->location ?: 'Not specified') }}</dd>

                                            <dt class="col-5 text-muted fw-normal">Production date</dt>
                                            <dd class="col-7">{{ $product->production_date?->format('M d, Y') ?? 'Not recorded' }}</dd>

                                            <dt class="col-5 text-muted fw-normal">Added to catalog</dt>
                                            <dd class="col-7">{{ $product->created_at?->format('M d, Y') ?? 'Not recorded' }}</dd>

                                            <dt class="col-5 text-muted fw-normal">Condition</dt>
                                            <dd class="col-7">{{ $product->condition ?: 'Not specified' }}</dd>

                                            <dt class="col-5 text-muted fw-normal">Single price</dt>
                                            <dd class="col-7 fw-bold text-danger">₱{{ number_format($product->sale_price ?? $product->price, 2) }}</dd>
                                        </dl>

                                        <h3 class="h6 fw-bold mt-3">Stock by branch</h3>
                                        @forelse($product->inventories as $inventory)
                                            <div class="d-flex justify-content-between border-bottom py-2">
                                                <span>{{ $inventory->branch?->branch_name ?? 'Branch' }} · {{ (int) $inventory->current_stock }} singles</span>
                                                <span class="fw-semibold">
                                                    @if($product->sets->isNotEmpty())
                                                        {{ $product->sets->map(fn ($set) => $set->name . ': ' . intdiv((int) $inventory->current_stock, max(1, $set->items_per_bundle)) . ' bundles')->implode(' · ') }}
                                                    @else
                                                        No bundle
                                                    @endif
                                                </span>
                                            </div>
                                        @empty
                                            <p class="text-muted mb-0">No stock record for this branch.</p>
                                        @endforelse

                                        @if($product->remarks)
                                            <h3 class="h6 fw-bold mt-3">Notes</h3>
                                            <p class="text-muted mb-0">{{ $product->remarks }}</p>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                @if($product->sets->isNotEmpty())
                                    <a href="{{ route('staff.product-sets.index', $product) }}" class="btn btn-outline-danger me-auto">
                                        View Bundles / Sets
                                    </a>
                                @endif
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body text-center py-5">
                            <p class="fw-semibold mb-1">No products found</p>
                            <p class="text-muted mb-0">Try changing or clearing your filters.</p>
                        </div>
                    </div>
                </div>
            @endforelse
        </div>

        <div class="staff-catalog-pagination mt-4">
            {{ $products->links() }}
        </div>

        @include('staff.partials.image-inspection-modal')
    </div>
@endsection

@section('scripts')
    <script src="{{ asset('js/image-inspection.js') }}"></script>
@endsection
