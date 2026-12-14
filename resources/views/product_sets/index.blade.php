@extends('layouts.app')

@section('title', 'Product Sets - Ohaiyo Japan Surplus')

@section('content')
    <div class="container-fluid px-0">
        <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-4">
            <div>
                <a href="{{ $backUrl }}" class="small text-decoration-none">
                    <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i> Back to product
                </a>
                <h1 class="h4 fw-bold mt-2 mb-1">Sets for {{ $product->name }}</h1>
                <p class="text-muted mb-0">Single price: ₱{{ number_format($product->sale_price ?? $product->price, 2) }}</p>
                <span class="badge text-bg-light border text-secondary mt-2">
                    <i class="fa-solid fa-location-dot me-1" aria-hidden="true"></i>
                    {{ $product->locationTag?->name ?? ($product->location ?: 'Location not tagged') }}
                </span>
            </div>
            <a href="{{ route($routePrefix . '.product-sets.create', $product) }}" class="btn btn-danger">
                <i class="fa-solid fa-plus me-1" aria-hidden="true"></i> Add set option
            </a>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <div class="d-grid gap-3">
            @forelse($product->sets as $set)
                @php
                    $itemsPerBundle = $set->items_per_bundle;
                    $singlePrice = (float) ($product->sale_price ?? $product->price ?? 0);
                    $individualTotal = $singlePrice * $itemsPerBundle;
                    $savings = $individualTotal - (float) $set->set_price;
                    $branchBundleStock = $product->inventories->map(function ($inventory) use ($itemsPerBundle) {
                        return [
                            'branch' => $inventory->branch?->branch_name ?? 'Branch',
                            'single_stock' => (int) $inventory->current_stock,
                            'available' => intdiv((int) $inventory->current_stock, max(1, $itemsPerBundle)),
                        ];
                    });
                    $galleryImages = collect($set->photos ?? [])
                        ->filter()
                        ->map(fn ($photo) => asset('images/product-sets/' . basename($photo)));
                    if ($galleryImages->isEmpty()) {
                        $galleryImages = collect([$product->image])
                            ->filter()
                            ->merge($product->images->pluck('image'))
                            ->unique()
                            ->map(fn ($photo) => asset('images/products/' . basename($photo)));
                    }
                    $galleryId = 'set-gallery-' . $set->id;
                @endphp
                <section class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                            <div>
                                <h2 class="h5 fw-bold mb-1">{{ $set->name }}</h2>
                                <p class="text-muted mb-0">Set price: <strong class="text-danger">₱{{ number_format($set->set_price, 2) }}</strong></p>
                                <span class="badge text-bg-light border text-secondary mt-2">
                                    <i class="fa-solid fa-location-dot me-1" aria-hidden="true"></i>
                                    {{ $product->locationTag?->name ?? ($product->location ?: 'Location not tagged') }}
                                </span>
                                @if($set->description)
                                    <p class="text-muted mt-2 mb-0">{{ $set->description }}</p>
                                @endif
                                <div class="mt-2">
                                    <span class="small text-muted me-1">Availability by branch:</span>
                                    @forelse($branchBundleStock as $branchStock)
                                        <span class="badge text-bg-light border text-secondary me-1">
                                            {{ $branchStock['branch'] }}: {{ $branchStock['single_stock'] }} pcs / {{ $branchStock['available'] }} bundles
                                        </span>
                                    @empty
                                        <span class="badge text-bg-secondary">No branch stock record</span>
                                    @endforelse
                                </div>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="{{ route($routePrefix . '.product-sets.edit', $set) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                                <form action="{{ route($routePrefix . '.product-sets.destroy', $set) }}" method="POST" onsubmit="return confirm('Remove this set option?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                                </form>
                            </div>
                        </div>

                        @if($galleryImages->isNotEmpty())
                            <button
                                type="button"
                                class="btn p-0 border-0 rounded overflow-hidden bg-light mt-3"
                                style="width: 180px; height: 140px;"
                                data-bs-toggle="modal"
                                data-bs-target="#{{ $galleryId }}"
                                aria-label="View photos for {{ $set->name }}"
                            >
                                <img src="{{ $galleryImages->first() }}" alt="{{ $set->name }}" class="w-100 h-100" style="object-fit: contain;">
                            </button>
                        @endif

                        <div class="row g-2 my-3">
                            <div class="col-sm-6">
                                <div class="bg-light rounded p-3 h-100">
                                    <div class="small text-muted">Individual component total</div>
                                    <strong>₱{{ number_format($individualTotal, 2) }}</strong>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="bg-light rounded p-3 h-100">
                                    <div class="small text-muted">
                                        {{ $savings > 0 ? 'Customer savings' : ($savings < 0 ? 'Above individual total' : 'Same as individual total') }}
                                    </div>
                                    <strong class="{{ $savings > 0 ? 'text-success' : 'text-dark' }}">
                                        {{ $savings > 0 ? 'Save ' : '' }}₱{{ number_format(abs($savings), 2) }}
                                    </strong>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Branch</th>
                                        <th class="text-end">Single stock</th>
                                        <th class="text-end">Items per bundle</th>
                                        <th class="text-end">Bundles available</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($branchBundleStock as $branchStock)
                                        <tr>
                                            <td>{{ $branchStock['branch'] }}</td>
                                            <td class="text-end">{{ $branchStock['single_stock'] }} pcs</td>
                                            <td class="text-end">{{ $itemsPerBundle }}</td>
                                            <td class="text-end fw-semibold">{{ $branchStock['available'] }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-muted text-center">No branch stock record</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>

                @if($galleryImages->isNotEmpty())
                    <div class="modal fade" id="{{ $galleryId }}" tabindex="-1" aria-labelledby="{{ $galleryId }}-title" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered modal-xl">
                            <div class="modal-content border-0 shadow-lg">
                                <div class="modal-header">
                                    <h2 class="modal-title fs-5 fw-bold" id="{{ $galleryId }}-title">{{ $set->name }} photos</h2>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body bg-light">
                                    <div id="{{ $galleryId }}-carousel" class="carousel slide" data-bs-interval="false">
                                        <div class="carousel-inner">
                                            @foreach($galleryImages as $imageIndex => $imageUrl)
                                                <div class="carousel-item {{ $imageIndex === 0 ? 'active' : '' }}">
                                                    <img src="{{ $imageUrl }}" alt="{{ $set->name }} photo {{ $imageIndex + 1 }}" class="d-block w-100" style="height: min(75vh, 760px); object-fit: contain;">
                                                </div>
                                            @endforeach
                                        </div>
                                        @if($galleryImages->count() > 1)
                                            <button class="carousel-control-prev" type="button" data-bs-target="#{{ $galleryId }}-carousel" data-bs-slide="prev" aria-label="Previous photo">
                                                <span class="carousel-control-prev-icon" aria-hidden="true" style="filter: invert(1);"></span>
                                            </button>
                                            <button class="carousel-control-next" type="button" data-bs-target="#{{ $galleryId }}-carousel" data-bs-slide="next" aria-label="Next photo">
                                                <span class="carousel-control-next-icon" aria-hidden="true" style="filter: invert(1);"></span>
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            @empty
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center py-5">
                        <h2 class="h6 fw-bold">No set options yet</h2>
                        <p class="text-muted mb-3">Create a linked set to offer a combined price for this product.</p>
                        <a href="{{ route($routePrefix . '.product-sets.create', $product) }}" class="btn btn-danger">Create first set</a>
                    </div>
                </div>
            @endforelse
        </div>
    </div>
@endsection
