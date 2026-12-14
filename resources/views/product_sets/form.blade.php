@extends('layouts.app')

@section('title', ($productSet ? 'Edit' : 'Create') . ' Product Set - Ohaiyo Japan Surplus')

@section('content')
    <div class="container-fluid px-0">
        <div class="mb-4">
            <a href="{{ $backUrl }}" class="small text-decoration-none">
                <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i> Back to sets
            </a>
            <h1 class="h4 fw-bold mt-2 mb-1">{{ $productSet ? 'Edit set option' : 'Create set option' }}</h1>
            <p class="text-muted mb-0">Linked to {{ $product->name }} ({{ $product->category->name }})</p>
        </div>

        @if($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ $formAction }}" method="POST" enctype="multipart/form-data" class="card border-0 shadow-sm">
            @csrf
            @if($formMethod !== 'POST')
                @method($formMethod)
            @endif
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-5">
                        <label for="set-name" class="form-label fw-semibold">Set name</label>
                        <input id="set-name" type="text" name="name" maxlength="150" value="{{ old('name', $productSet?->name) }}" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label for="items-per-bundle" class="form-label fw-semibold">Items per bundle</label>
                        <input id="items-per-bundle" type="number" name="items_per_bundle" min="1" max="999" step="1" value="{{ old('items_per_bundle', $productSet?->items_per_bundle ?? 1) }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label for="set-price" class="form-label fw-semibold">Bundle price (₱)</label>
                        <input id="set-price" type="number" name="set_price" min="0" step="0.01" value="{{ old('set_price', $productSet?->set_price) }}" class="form-control" required>
                    </div>
                </div>

                <div class="mt-3">
                    <label for="set-description" class="form-label fw-semibold">Bundle description</label>
                    <textarea id="set-description" name="description" rows="2" maxlength="2000" class="form-control">{{ old('description', $productSet?->description) }}</textarea>
                </div>

                <div class="mt-3">
                    <label for="set-photos" class="form-label fw-semibold">Set Photos (optional)</label>
                    <input id="set-photos" type="file" name="images[]" accept="image/jpeg,image/png,image/gif,image/webp" class="form-control" multiple>
                    <div class="form-text">If no set photos are uploaded, the linked product's photos are shown. Uploading new photos replaces the current set photos.</div>
                    @if($productSet?->photos)
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            @foreach($productSet->photos as $photo)
                                <img src="{{ asset('images/product-sets/' . basename($photo)) }}" alt="{{ $productSet->name }} photo" width="72" height="72" class="rounded border object-fit-cover">
                            @endforeach
                        </div>
                    @endif
                </div>

            </div>
            <div class="card-footer bg-white d-flex justify-content-end gap-2 p-3">
                <a href="{{ $backUrl }}" class="btn btn-light border">Cancel</a>
                <button type="submit" class="btn btn-danger">{{ $productSet ? 'Save changes' : 'Create set' }}</button>
            </div>
        </form>
    </div>
@endsection

