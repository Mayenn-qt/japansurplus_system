@extends('layouts.app')

@section('title', 'Product Details - Ohaiyo Japan Surplus')

@section('content')
    @php
        $primaryImage = $product->image ?: $product->images->first()?->image;
        $galleryImages = collect([$product->image])
            ->filter()
            ->merge($product->images->pluck('image'))
            ->unique()
            ->values();
    @endphp

    <div class="container-fluid px-0">
        <div class="mb-4">
            <a href="{{ route('staff.products.index') }}" class="small text-decoration-none">
                <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i> Back to products
            </a>
            <h1 class="h4 fw-bold mt-2 mb-0">Product Details</h1>
        </div>

        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="ratio ratio-4x3 bg-light rounded-top overflow-hidden">
                        @if($primaryImage)
                            <button type="button" class="border-0 p-0 bg-transparent" data-bs-toggle="modal" data-bs-target="#product-gallery-modal" aria-label="View photos for {{ $product->name }}">
                                <img
                                    src="{{ asset('images/products/' . basename($primaryImage)) }}"
                                    alt="{{ $product->name }}"
                                    class="w-100 h-100 object-fit-cover"
                                >
                            </button>
                        @else
                            <div class="d-flex align-items-center justify-content-center text-secondary">
                                <i class="fa-regular fa-image fa-3x" aria-hidden="true"></i>
                                <span class="visually-hidden">No product photo available</span>
                            </div>
                        @endif
                    </div>
                    <div class="card-body">
                        <h2 class="h5 fw-bold">{{ $product->name }}</h2>
                        <p class="text-muted mb-0">{{ $product->category?->name ?? 'Uncategorized' }}</p>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h2 class="h6 fw-bold mb-3">Product information</h2>
                        <dl class="row mb-0">
                            <dt class="col-sm-4 text-muted fw-normal">Category</dt>
                            <dd class="col-sm-8">{{ $product->category?->name ?? 'Uncategorized' }}</dd>

                            <dt class="col-sm-4 text-muted fw-normal">Item location tag</dt>
                            <dd class="col-sm-8"><span class="badge text-bg-light border text-secondary">{{ $product->locationTag?->name ?? ($product->location ?: 'Location not tagged') }}</span></dd>

                            <dt class="col-sm-4 text-muted fw-normal">Production date</dt>
                            <dd class="col-sm-8">{{ $product->production_date?->format('M d, Y') ?? 'Not recorded' }}</dd>

                            <dt class="col-sm-4 text-muted fw-normal">Added to catalog</dt>
                            <dd class="col-sm-8">{{ $product->created_at?->format('M d, Y') ?? 'Not recorded' }}</dd>

                            <dt class="col-sm-4 text-muted fw-normal">Condition</dt>
                            <dd class="col-sm-8">{{ $product->condition ?: 'Not specified' }}</dd>

                            <dt class="col-sm-4 text-muted fw-normal">Single price</dt>
                            <dd class="col-sm-8 fw-bold text-danger">₱{{ number_format($product->sale_price ?? $product->price, 2) }}</dd>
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

                        @if($product->sets->isNotEmpty())
                            <div class="border-top mt-4 pt-3">
                                <h3 class="h6 fw-bold mb-2">Linked set options</h3>
                                @foreach($product->sets as $set)
                                    <div class="small text-muted">
                                        {{ $set->name }} — {{ $set->items_per_bundle }} pcs — ₱{{ number_format($set->set_price, 2) }}
                                        <span class="d-block text-success">
                                            {{ intdiv((int) ($product->inventories->first()?->current_stock ?? 0), max(1, $set->items_per_bundle)) }} bundles available in your branch
                                        </span>
                                        @if($set->description)<span class="d-block">{{ $set->description }}</span>@endif
                                    </div>
                                @endforeach
                                <a href="{{ route('staff.product-sets.index', $product) }}" class="btn btn-danger w-100 mt-3">
                                    View Bundles / Sets
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if($galleryImages->isNotEmpty())
        <div class="modal fade" id="product-gallery-modal" tabindex="-1" aria-labelledby="product-gallery-modal-title" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-xl">
                <div class="modal-content border-0 shadow-lg">
                    <div class="modal-header">
                        <h2 class="modal-title fs-5 fw-bold" id="product-gallery-modal-title">{{ $product->name }} photos</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body bg-light">
                        <div id="product-gallery-carousel" class="carousel slide" data-bs-interval="false">
                            <div class="carousel-inner">
                                @foreach($galleryImages as $imageIndex => $imagePath)
                                    <div class="carousel-item {{ $imageIndex === 0 ? 'active' : '' }}">
                                        <img
                                            src="{{ asset('images/products/' . basename($imagePath)) }}"
                                            alt="{{ $product->name }} photo {{ $imageIndex + 1 }}"
                                            class="d-block w-100"
                                            data-product-image-zoom
                                            style="height: min(75vh, 760px); object-fit: contain;"
                                        >
                                    </div>
                                @endforeach
                            </div>
                            @if($galleryImages->count() > 1)
                                <button class="carousel-control-prev" type="button" data-bs-target="#product-gallery-carousel" data-bs-slide="prev" aria-label="Previous photo">
                                    <span class="carousel-control-prev-icon" aria-hidden="true" style="filter: invert(1);"></span>
                                </button>
                                <button class="carousel-control-next" type="button" data-bs-target="#product-gallery-carousel" data-bs-slide="next" aria-label="Next photo">
                                    <span class="carousel-control-next-icon" aria-hidden="true" style="filter: invert(1);"></span>
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

@section('scripts')
    <script>
        document.querySelectorAll('[data-product-image-zoom]').forEach(image => {
            image.addEventListener('click', () => {
                image.style.transform = image.style.transform ? '' : 'scale(1.7)';
                image.style.cursor = image.style.transform ? 'zoom-out' : 'zoom-in';
            });
        });
    </script>
@endsection
