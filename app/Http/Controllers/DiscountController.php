<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Discount;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DiscountController extends Controller
{
    public function index()
    {
        return view('owner.discounts', [
            'discounts' => Discount::with('category')->latest()->get(),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        Discount::create($this->validateDiscount($request));

        return redirect()->route('owner.discounts.index')->with('success', 'Discount rule created.');
    }

    public function update(Request $request, Discount $discount)
    {
        $discount->update($this->validateDiscount($request));

        return redirect()->route('owner.discounts.index')->with('success', 'Discount rule updated.');
    }

    public function destroy(Discount $discount)
    {
        $discount->delete();

        return redirect()->route('owner.discounts.index')->with('success', 'Discount rule removed.');
    }

    private function validateDiscount(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'min_purchase' => ['required', 'numeric', 'min:0'],
            'discount_type' => ['required', 'in:fixed,percentage'],
            'discount_value' => ['required', 'numeric', 'min:0'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'applicable_condition' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if ($validated['discount_type'] === 'percentage' && (float) $validated['discount_value'] > 100) {
            throw ValidationException::withMessages([
                'discount_value' => 'A percentage discount cannot exceed 100%.',
            ]);
        }

        $validated['is_active'] = $request->boolean('is_active');

        return $validated;
    }
}
