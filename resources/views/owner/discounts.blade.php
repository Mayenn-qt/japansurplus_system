@extends('layouts.app')

@section('title', 'Discount Rules - Ohaiyo Japan Surplus')

@section('content')
    @include('dashboard.sidebar')
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h4 fw-bold mb-1">Discount rules</h1>
                <p class="text-muted mb-0">Rules are checked against the POS cart on the server before they are applied.</p>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">Create a discount rule</div>
            <form method="POST" action="{{ route('owner.discounts.store') }}" class="card-body">
                @csrf
                @include('owner.partials.discount-fields', ['discount' => null, 'formId' => 'new'])
                <button class="btn btn-danger mt-3" type="submit">Add rule</button>
            </form>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Configured rules</div>
            <div class="card-body p-0">
                @forelse($discounts as $discount)
                    <form method="POST" action="{{ route('owner.discounts.update', $discount) }}" class="border-bottom p-3">
                        @csrf
                        @method('PUT')
                        @include('owner.partials.discount-fields', ['discount' => $discount, 'formId' => $discount->id])
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <span class="badge {{ $discount->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">
                                {{ $discount->is_active ? 'Active' : 'Inactive' }}
                            </span>
                            <div class="d-flex gap-2">
                                <button class="btn btn-sm btn-outline-danger" type="submit">Save changes</button>
                                <button class="btn btn-sm btn-outline-secondary" type="submit" form="delete-discount-{{ $discount->id }}">Delete</button>
                            </div>
                        </div>
                    </form>
                    <form id="delete-discount-{{ $discount->id }}" method="POST" action="{{ route('owner.discounts.destroy', $discount) }}">
                        @csrf
                        @method('DELETE')
                    </form>
                @empty
                    <p class="text-muted text-center p-4 mb-0">No discount rules configured.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
