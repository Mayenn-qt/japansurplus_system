@extends('layouts.app')

@section('title', 'Product Details - Ohaiyo Japan Surplus')

@section('content')
    @php
        $primaryImage = $product->image ?: $product->images->first()?->image;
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
                            <img
                                src="{{ asset('images/products/' . basename($primaryImage)) }}"
                                alt="{{ $product->name }}"
                                class="w-100 h-100 object-fit-cover"
                            >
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

                            <dt class="col-sm-4 text-muted fw-normal">Storage location</dt>
                            <dd class="col-sm-8">{{ $product->location ?: 'Not specified' }}</dd>

                            <dt class="col-sm-4 text-muted fw-normal">Added to catalog</dt>
                            <dd class="col-sm-8">{{ $product->created_at?->format('M d, Y') ?? 'Not recorded' }}</dd>

                            <dt class="col-sm-4 text-muted fw-normal">Condition</dt>
                            <dd class="col-sm-8">{{ $product->condition ?: 'Not specified' }}</dd>

                            <dt class="col-sm-4 text-muted fw-normal">Price</dt>
                            <dd class="col-sm-8 fw-bold text-danger">₱{{ number_format($product->price, 2) }}</dd>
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
        </div>
    </div>
@endsection
