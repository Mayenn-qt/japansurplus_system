<div class="card border mb-3"
     data-product-set-editor
     data-next-set-index="{{ $setOptions->count() }}"
     {{ $parentProduct?->category?->supportsProductSets() ? '' : 'hidden' }}>
    <div class="card-header bg-light">
        <div class="form-check">
            <input
                type="checkbox"
                name="set_options_enabled"
                value="1"
                class="form-check-input"
                id="setOptionsEnabled{{ $parentProduct?->id ?? 'new' }}"
                data-set-enabled
                @checked($initiallyEnabled)
            >
            <label class="form-check-label fw-bold" for="setOptionsEnabled{{ $parentProduct?->id ?? 'new' }}">
                Enable Bundle Pricing
            </label>
        </div>
        <small class="text-muted">Bundle availability is calculated from each branch's single-item stock.</small>
    </div>
    <div class="card-body" data-set-fields {{ $initiallyEnabled ? '' : 'hidden' }}>
        <div class="d-flex justify-content-end mb-3">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-add-set>
                <i class="fa-solid fa-plus me-1" aria-hidden="true"></i> Add bundle option
            </button>
        </div>
        <div class="d-grid gap-3" data-set-list>
            @foreach($setOptions as $setIndex => $set)
                <div class="border rounded-3 p-3" data-set-option data-set-index="{{ $setIndex }}">
                    <input type="hidden" name="set_options[{{ $setIndex }}][id]" value="{{ $set->id }}">
                    <div class="row g-2 align-items-end mb-3">
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold">Bundle / Set Name</label>
                            <input name="set_options[{{ $setIndex }}][name]" class="form-control form-control-sm" value="{{ $set->name }}" maxlength="150" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Items per Bundle</label>
                            <input name="set_options[{{ $setIndex }}][items_per_bundle]" type="number" min="1" max="999" step="1" value="{{ $set->items_per_bundle }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Bundle Price (₱)</label>
                            <input name="set_options[{{ $setIndex }}][set_price]" type="number" min="0" step="0.01" value="{{ $set->set_price }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-1">
                            <button type="button" class="btn btn-sm btn-outline-danger w-100" data-remove-set aria-label="Remove bundle">
                                <i class="fa-solid fa-trash" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Bundle Description</label>
                            <textarea name="set_options[{{ $setIndex }}][description]" class="form-control form-control-sm" rows="2" maxlength="2000">{{ $set->description }}</textarea>
                        </div>
                    </div>
                    @if(!empty($set->photos))
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            @foreach($set->photos as $photo)
                                <img src="{{ asset('images/product-sets/' . basename($photo)) }}" alt="{{ $set->name }} photo" width="56" height="56" class="rounded border object-fit-cover">
                            @endforeach
                        </div>
                    @endif
                    <label class="form-label small fw-semibold">Bundle Photos (optional)</label>
                    <input type="file" name="set_options[{{ $setIndex }}][images][]" class="form-control form-control-sm" accept="image/jpeg,image/png,image/gif,image/webp" multiple>
                    <div class="form-text">Leave empty to keep current photos.</div>
                </div>
            @endforeach
        </div>
        @if($setOptions->isEmpty())
            <p class="text-muted small mb-0" data-set-empty>No bundle options have been added.</p>
        @endif
    </div>

    <template data-set-template>
        <div class="border rounded-3 p-3" data-set-option data-set-index="__SET_INDEX__">
            <div class="row g-2 align-items-end mb-3">
                <div class="col-md-5">
                    <label class="form-label small fw-semibold">Bundle / Set Name</label>
                    <input name="set_options[__SET_INDEX__][name]" class="form-control form-control-sm" maxlength="150" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Items per Bundle</label>
                    <input name="set_options[__SET_INDEX__][items_per_bundle]" type="number" min="1" max="999" step="1" value="1" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Bundle Price (₱)</label>
                    <input name="set_options[__SET_INDEX__][set_price]" type="number" min="0" step="0.01" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-1">
                    <button type="button" class="btn btn-sm btn-outline-danger w-100" data-remove-set aria-label="Remove bundle">
                        <i class="fa-solid fa-trash" aria-hidden="true"></i>
                    </button>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Bundle Description</label>
                    <textarea name="set_options[__SET_INDEX__][description]" class="form-control form-control-sm" rows="2" maxlength="2000"></textarea>
                </div>
            </div>
            <label class="form-label small fw-semibold">Bundle Photos (optional)</label>
            <input type="file" name="set_options[__SET_INDEX__][images][]" class="form-control form-control-sm" accept="image/jpeg,image/png,image/gif,image/webp" multiple>
        </div>
    </template>
</div>
