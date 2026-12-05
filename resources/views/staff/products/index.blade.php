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
                    <div class="col-12 col-md-5">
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
                    <div class="col-12 col-md-3">
                        <label for="product-category" class="form-label small fw-semibold">Category</label>
                        <select id="product-category" name="category_id" class="form-select">
                            <option value="">All categories</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-3">
                        <label for="product-location" class="form-label small fw-semibold">Storage location</label>
                        <input
                            id="product-location"
                            type="search"
                            name="location"
                            value="{{ request('location') }}"
                            class="form-control"
                            placeholder="e.g. Cabinet 3"
                        >
                    </div>
                    <div class="col-12 col-md-1 d-grid">
                        <button type="submit" class="btn btn-danger" aria-label="Apply product filters">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                @if(request()->anyFilled(['search', 'category_id', 'location']))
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
                    $currentStock = (int) $product->inventories->sum('current_stock');
                    $detailModalId = 'product-details-' . $product->id;
                @endphp
                <div class="col">
                    <article class="card h-100 border-0 shadow-sm overflow-hidden">
                        <div class="ratio ratio-4x3 bg-light">
                            @if($primaryImage)
                                <img
                                    src="{{ asset('images/products/' . basename($primaryImage)) }}"
                                    alt="{{ $product->name }}"
                                    class="w-100 h-100 object-fit-cover"
                                >
                            @else
                                <div class="d-flex align-items-center justify-content-center text-secondary">
                                    <i class="fa-regular fa-image fa-2x" aria-hidden="true"></i>
                                    <span class="visually-hidden">No product photo available</span>
                                </div>
                            @endif
                        </div>
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <h2 class="h6 fw-bold mb-0">{{ $product->name }}</h2>
                                <span class="badge {{ $currentStock > 0 ? 'text-bg-secondary' : 'text-bg-danger' }} flex-shrink-0">
                                    {{ $currentStock }} in stock
                                </span>
                            </div>
                            <p class="small text-muted mb-2">{{ $product->category?->name ?? 'Uncategorized' }}</p>
                            <p class="fw-bold text-danger mb-3">₱{{ number_format($product->price, 2) }}</p>
                            <button
                                type="button"
                                class="btn btn-outline-secondary mt-auto"
                                data-bs-toggle="modal"
                                data-bs-target="#{{ $detailModalId }}"
                            >
                                View Details
                            </button>
                        </div>
                    </article>
                </div>

                <div class="modal fade" id="{{ $detailModalId }}" tabindex="-1" aria-labelledby="{{ $detailModalId }}-label" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
                        <div class="modal-content border-0 shadow">
                            <div class="modal-header">
                                <h2 class="modal-title fs-5 fw-bold" id="{{ $detailModalId }}-label">{{ $product->name }}</h2>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="row g-4">
                                    <div class="col-md-6">
                                        <div class="ratio ratio-4x3 rounded bg-light overflow-hidden">
                                            @if($primaryImage)
                                                <img
                                                    src="{{ asset('images/products/' . basename($primaryImage)) }}"
                                                    alt="{{ $product->name }}"
                                                    class="w-100 h-100 object-fit-cover"
                                                    data-product-main-image
                                                >
                                            @else
                                                <div class="d-flex align-items-center justify-content-center text-secondary">
                                                    <i class="fa-regular fa-image fa-3x" aria-hidden="true"></i>
                                                    <span class="visually-hidden">No product photo available</span>
                                                </div>
                                            @endif
                                        </div>
                                        @if($galleryImages->isNotEmpty())
                                            <div class="d-flex flex-wrap gap-2 mt-2">
                                                @foreach($galleryImages as $imageIndex => $imagePath)
                                                    <button
                                                        type="button"
                                                        class="btn p-0 rounded border border-2 {{ $imageIndex === 0 ? 'border-danger-subtle' : 'border-secondary-subtle' }}"
                                                        data-product-photo
                                                        data-src="{{ asset('images/products/' . basename($imagePath)) }}"
                                                        data-alt="{{ $product->name }} photo {{ $imageIndex + 1 }}"
                                                        aria-label="Show photo {{ $imageIndex + 1 }} of {{ $galleryImages->count() }}"
                                                        aria-pressed="{{ $imageIndex === 0 ? 'true' : 'false' }}"
                                                    >
                                                        <img
                                                            src="{{ asset('images/products/' . basename($imagePath)) }}"
                                                            alt=""
                                                            class="rounded object-fit-cover"
                                                            width="64"
                                                            height="64"
                                                        >
                                                    </button>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                    <div class="col-md-6">
                                        <dl class="row mb-0">
                                            <dt class="col-5 text-muted fw-normal">Category</dt>
                                            <dd class="col-7">{{ $product->category?->name ?? 'Uncategorized' }}</dd>

                                            <dt class="col-5 text-muted fw-normal">Storage location</dt>
                                            <dd class="col-7">{{ $product->location ?: 'Not specified' }}</dd>

                                            <dt class="col-5 text-muted fw-normal">Added to catalog</dt>
                                            <dd class="col-7">{{ $product->created_at?->format('M d, Y') ?? 'Not recorded' }}</dd>

                                            <dt class="col-5 text-muted fw-normal">Condition</dt>
                                            <dd class="col-7">{{ $product->condition ?: 'Not specified' }}</dd>

                                            <dt class="col-5 text-muted fw-normal">Price</dt>
                                            <dd class="col-7 fw-bold text-danger">₱{{ number_format($product->price, 2) }}</dd>
                                        </dl>

                                        <h3 class="h6 fw-bold mt-3">Stock by branch</h3>
                                        @forelse($product->inventories as $inventory)
                                            <div class="d-flex justify-content-between border-bottom py-2">
                                                <span>{{ $inventory->branch?->branch_name ?? 'Branch' }}</span>
                                                <span class="fw-semibold">{{ (int) $inventory->current_stock }} units</span>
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
    </div>
@endsection

@section('scripts')
    <script>
        document.addEventListener('click', function (event) {
            const thumbnail = event.target.closest('[data-product-photo]');
            if (!thumbnail) return;

            const modal = thumbnail.closest('.modal');
            if (!modal) return;

            const mainImage = modal.querySelector('[data-product-main-image]');
            if (!mainImage) return;

            mainImage.src = thumbnail.dataset.src;
            mainImage.alt = thumbnail.dataset.alt;

            modal.querySelectorAll('[data-product-photo]').forEach(function (button) {
                const isActive = button === thumbnail;
                button.classList.toggle('border-danger-subtle', isActive);
                button.classList.toggle('border-secondary-subtle', !isActive);
                button.setAttribute('aria-pressed', String(isActive));
            });
        });
    </script>
@endsection
