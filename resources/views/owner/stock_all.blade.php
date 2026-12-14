@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
        <div class="p-3 border-bottom bg-light d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0" style="color: var(--ink);">All Stock Monitoring Records</h5>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('owner.stock-transfers.index') }}" class="btn btn-danger btn-sm">Stock transfers</a>
                <form method="GET" action="{{ route('owner.stock.all') }}" class="d-flex gap-2">
                    <input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Product or SKU" aria-label="Search products">
                    <select name="stock_level" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Filter by stock level">
                        <option value="">All stock levels</option>
                        <option value="in_stock" @selected(request('stock_level') === 'in_stock')>In stock</option>
                        <option value="out_of_stock" @selected(request('stock_level') === 'out_of_stock')>Out of stock</option>
                    </select>
                    <select name="branch_id" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Filter inventory by branch">
                        <option value="">All Branches</option>
                        @foreach($branches ?? [] as $branch)
                            <option value="{{ $branch->id }}" {{ request('branch_id') == $branch->id ? 'selected' : '' }}>
                                {{ $branch->branch_name }}
                            </option>
                        @endforeach
                    </select>
                </form>
                <a href="{{ route('owner.stock') }}" class="btn btn-secondary btn-sm px-3" style="border-radius: 6px;">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back
                </a>
            </div>
        </div>
        
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;">
                    <tr>
                        <th class="py-3 ps-4">Product</th>
                        <th class="py-3">Location tag</th>
                        <th class="py-3">Condition</th>
                        @foreach($branches as $branch)
                            <th class="py-3 text-center">{{ $branch->branch_name }}</th>
                        @endforeach
                        <th class="py-3 pe-4 text-end">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                        <tr>
                            <td class="ps-4">
                                <div class="bg-light rounded-3 overflow-hidden d-flex align-items-center justify-content-center border" style="width: 56px; height: 56px;">
                                    @if($product->image)
                                        <img src="{{ asset('images/products/' . basename($product->image)) }}" alt="{{ $product->name }}" style="width: 100%; height: 100%; object-fit: cover;">
                                    @else
                                        <i class="fa-solid fa-image text-muted" aria-hidden="true"></i>
                                    @endif
                                </div>
                                <span class="fw-bold d-block mt-1">{{ $product->name }}</span>
                                <span class="text-muted small">{{ $product->sku }}</span>
                            </td>
                            <td><span class="badge text-bg-light border text-secondary">{{ $product->locationTag?->name ?? ($product->location ?: 'Location not tagged') }}</span></td>
                            <td class="text-secondary">{{ $product->condition ?: 'Not specified' }}</td>
                            @foreach($branches as $branch)
                                @php $branchStock = (int) ($product->inventories->firstWhere('branch_id', $branch->id)?->current_stock ?? 0); @endphp
                                <td class="text-center fw-semibold">{{ $branchStock }}</td>
                            @endforeach
                            <td class="pe-4 text-end fw-bold">{{ (int) $product->inventories->sum('current_stock') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 4 + $branches->count() }}" class="text-center py-4 text-muted">No products found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <div class="card-footer bg-white py-3">
            {{ $products->links() }}
        </div>
    </div>
</div>
@endsection