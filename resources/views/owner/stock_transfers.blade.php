@extends('layouts.app')

@section('title', 'Stock Transfers - Ohaiyo Japan Surplus')

@section('content')
    @include('dashboard.sidebar')
    <div class="container-fluid py-4">
        <div class="mb-4">
            <h1 class="h4 fw-bold mb-1">Stock transfers</h1>
            <p class="text-muted mb-0">Requests remain pending until approved. Approval moves stock between branch inventories.</p>
        </div>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">Request a transfer</div>
            <form method="POST" action="{{ route('owner.stock-transfers.store') }}" class="card-body">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label" for="transfer-product">Product</label>
                        <select id="transfer-product" name="product_id" class="form-select" required>
                            <option value="">Select product</option>
                            @foreach($products as $product)
                                <option value="{{ $product->id }}">{{ $product->name }} ({{ $product->sku }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="transfer-source">From</label>
                        <select id="transfer-source" name="source_branch_id" class="form-select" required>
                            <option value="">Source branch</option>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}">{{ $branch->branch_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="transfer-target">To</label>
                        <select id="transfer-target" name="target_branch_id" class="form-select" required>
                            <option value="">Target branch</option>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}">{{ $branch->branch_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-1">
                        <label class="form-label" for="transfer-quantity">Qty</label>
                        <input id="transfer-quantity" type="number" name="quantity" min="1" max="999999" class="form-control" required>
                    </div>
                    <div class="col-md-2 d-grid">
                        <button class="btn btn-danger" type="submit">Request transfer</button>
                    </div>
                </div>
            </form>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Product</th>
                            <th>Transfer</th>
                            <th>Quantity</th>
                            <th>Status</th>
                            <th>Requested by</th>
                            <th>Approved by</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transfers as $transfer)
                            <tr>
                                <td>{{ $transfer->product->name }}</td>
                                <td>{{ $transfer->sourceBranch->branch_name }} → {{ $transfer->targetBranch->branch_name }}</td>
                                <td>{{ $transfer->quantity }}</td>
                                <td><span class="badge {{ $transfer->status === 'approved' ? 'text-bg-success' : ($transfer->status === 'pending' ? 'text-bg-warning' : 'text-bg-secondary') }}">{{ ucfirst($transfer->status) }}</span></td>
                                <td>{{ $transfer->requester->name }}</td>
                                <td>{{ $transfer->approver?->name ?? '—' }}</td>
                                <td class="text-end">
                                    @if($transfer->status === 'pending')
                                        <div class="d-inline-flex gap-1">
                                            <form method="POST" action="{{ route('owner.stock-transfers.approve', $transfer) }}">
                                                @csrf
                                                <button class="btn btn-sm btn-success" type="submit">Approve</button>
                                            </form>
                                            <form method="POST" action="{{ route('owner.stock-transfers.reject', $transfer) }}">
                                                @csrf
                                                <button class="btn btn-sm btn-outline-secondary" type="submit">Reject</button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="text-muted">Processed</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">No stock transfers yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white">{{ $transfers->links() }}</div>
        </div>
    </div>
@endsection
