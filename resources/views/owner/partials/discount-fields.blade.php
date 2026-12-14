<div class="row g-3">
    <div class="col-md-3">
        <label class="form-label" for="discount-name-{{ $formId }}">Rule name</label>
        <input id="discount-name-{{ $formId }}" name="name" class="form-control" maxlength="150" value="{{ old('name', $discount?->name) }}" required>
    </div>
    <div class="col-md-2">
        <label class="form-label" for="discount-min-{{ $formId }}">Minimum purchase (₱)</label>
        <input id="discount-min-{{ $formId }}" name="min_purchase" type="number" min="0" step="0.01" class="form-control" value="{{ old('min_purchase', $discount?->min_purchase ?? 0) }}" required>
    </div>
    <div class="col-md-2">
        <label class="form-label" for="discount-type-{{ $formId }}">Discount type</label>
        <select id="discount-type-{{ $formId }}" name="discount_type" class="form-select" required>
            <option value="fixed" @selected(old('discount_type', $discount?->discount_type) === 'fixed')>Fixed amount</option>
            <option value="percentage" @selected(old('discount_type', $discount?->discount_type) === 'percentage')>Percentage</option>
        </select>
    </div>
    <div class="col-md-2">
        <label class="form-label" for="discount-value-{{ $formId }}">Value</label>
        <input id="discount-value-{{ $formId }}" name="discount_value" type="number" min="0" step="0.01" class="form-control" value="{{ old('discount_value', $discount?->discount_value) }}" required>
    </div>
    <div class="col-md-3">
        <label class="form-label" for="discount-category-{{ $formId }}">Applicable category</label>
        <select id="discount-category-{{ $formId }}" name="category_id" class="form-select">
            <option value="">All categories</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('category_id', $discount?->category_id) === (string) $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-9">
        <label class="form-label" for="discount-condition-{{ $formId }}">Applicable item condition (optional)</label>
        <input id="discount-condition-{{ $formId }}" name="applicable_condition" class="form-control" maxlength="255" value="{{ old('applicable_condition', $discount?->applicable_condition) }}" placeholder="e.g. Good">
    </div>
    <div class="col-md-3 d-flex align-items-end">
        <input type="hidden" name="is_active" value="0">
        <div class="form-check mb-2">
            <input id="discount-active-{{ $formId }}" name="is_active" type="checkbox" value="1" class="form-check-input" @checked(old('is_active', $discount?->is_active ?? true))>
            <label class="form-check-label" for="discount-active-{{ $formId }}">Active at POS</label>
        </div>
    </div>
</div>
