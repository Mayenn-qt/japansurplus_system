<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Product;
use App\Models\Category;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Inventory;
use App\Models\Discount;
use App\Models\LocationTag;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class StaffSalesController extends Controller
{
    public function sales(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'location_tag' => ['nullable', 'string', 'max:255'],
        ]);
        $user = Auth::user();
        $branchId = $user->branch_id;
        abort_unless($branchId, 403, 'Your staff account must be assigned to a branch.');

        $query = Product::with([
            'category',
            'locationTag',
            'inventories' => function ($query) use ($branchId) {
                $query->where('branch_id', $branchId);
            },
            'sets.items.product.inventories' => function ($query) use ($branchId) {
                $query->where('branch_id', $branchId);
            },
        ]);

        // Search filter
        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            if ($search !== '') {
                $query->where(function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('sku', 'like', "%{$search}%")
                      ->orWhere('location', 'like', "%{$search}%")
                      ->orWhereHas('locationTag', fn ($tagQuery) => $tagQuery->where('name', 'like', "%{$search}%"));
                });
            }
        }

        // Category filter
        if (!empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (!empty($filters['location_tag'])) {
            $query->where(function ($locationQuery) use ($filters) {
                $locationQuery->where('location', $filters['location_tag'])
                    ->orWhereHas('locationTag', fn ($tagQuery) => $tagQuery->where('name', $filters['location_tag']));
            });
        }

        $query->whereHas('inventories', function ($query) use ($branchId) {
            $query->where('branch_id', $branchId)->where('current_stock', '>', 0);
        });

        $products = $query->orderBy('sku', 'asc')->paginate(12)->appends($request->query());
        $categories = Category::all();
        $locationTags = LocationTag::orderBy('name')->pluck('name');
        $discounts = Discount::active()->orderBy('name')->get();

        return view('staff.sales.pos', compact('products', 'categories', 'user', 'locationTags', 'discounts'));
    }

    public function cart()
    {
        return view('staff.sales.cart');
    }

    public function checkout(Request $request)
    {
        return view('staff.sales.checkout');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'cart_data' => 'required|json',
            'money_received' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'discount_id' => ['nullable', 'integer', 'exists:discounts,id'],
            'authorization_email' => ['nullable', 'email'],
            'password' => ['nullable', 'string'],
            'is_suki' => 'nullable|boolean',
        ]);

        $submittedCart = json_decode($validated['cart_data'], true);
        if (!is_array($submittedCart) || empty($submittedCart)) {
            throw ValidationException::withMessages(['cart_data' => 'The cart is empty.']);
        }

        $cart = collect($submittedCart)->map(function ($item) {
            if (!is_array($item)) {
                return null;
            }

            $productId = filter_var($item['id'] ?? null, FILTER_VALIDATE_INT);
            $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
            $productSetId = isset($item['product_set_id']) && $item['product_set_id'] !== ''
                ? filter_var($item['product_set_id'], FILTER_VALIDATE_INT)
                : null;
            if (
                $productId === false
                || $productId < 1
                || $quantity === false
                || $quantity < 1
                || $quantity > 999
                || ($productSetId !== null && ($productSetId === false || $productSetId < 1))
            ) {
                return null;
            }

            return [
                'id' => $productId,
                'quantity' => $quantity,
                'is_free' => filter_var($item['is_free'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'product_set_id' => $productSetId,
            ];
        });

        if ($cart->contains(null)) {
            throw ValidationException::withMessages(['cart_data' => 'The cart contains an invalid product quantity.']);
        }

        $cart = $cart
            ->groupBy(fn ($item) => $item['id'] . ':' . (int) $item['is_free'] . ':' . ($item['product_set_id'] ?? 'individual'))
            ->map(function ($group) {
                $item = $group->first();
                $item['quantity'] = $group->sum('quantity');

                return $item;
            })
            ->values();

        $branchId = Auth::user()->branch_id;
        abort_unless($branchId, 403, 'Your staff account must be assigned to a branch.');
        $isSuki = $request->boolean('is_suki');
        $discount = (float) ($validated['discount'] ?? 0);
        $discountId = isset($validated['discount_id']) ? (int) $validated['discount_id'] : null;
        $moneyReceived = (float) $validated['money_received'];
        $authorizationEmail = $validated['authorization_email'] ?? null;
        $authorizationPassword = $validated['password'] ?? null;

        DB::transaction(function () use (
            $cart,
            $branchId,
            $isSuki,
            $discount,
            $discountId,
            $moneyReceived,
            $authorizationEmail,
            $authorizationPassword
        ) {
            $productIds = $cart->pluck('id')->unique()->values();
            $products = Product::with('category')
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($products->count() !== $productIds->count()) {
                throw ValidationException::withMessages(['cart_data' => 'One or more products no longer exist.']);
            }

            $setIds = $cart->pluck('product_set_id')->filter()->unique()->values();
            $sets = $setIds->isEmpty()
                ? collect()
                : \App\Models\ProductSet::with('items')
                    ->whereIn('id', $setIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

            if ($sets->count() !== $setIds->count()) {
                throw ValidationException::withMessages(['cart_data' => 'One or more selected set options are no longer available.']);
            }

            $discountRule = $discountId
                ? \App\Models\Discount::whereKey($discountId)->lockForUpdate()->first()
                : null;
            if ($discountId && (! $discountRule || ! $discountRule->is_active)) {
                throw ValidationException::withMessages(['discount_id' => 'The selected discount rule is no longer active.']);
            }
            if ($discountRule && $discount > 0) {
                throw ValidationException::withMessages(['discount' => 'Choose a discount rule or a manual discount, not both.']);
            }

            $lines = collect();
            $requestedQuantities = collect();
            $eligibleSubtotal = 0.0;

            foreach ($cart as $cartItem) {
                $product = $products->get($cartItem['id']);
                $productSet = $cartItem['product_set_id']
                    ? $sets->get($cartItem['product_set_id'])
                    : null;

                if ($productSet) {
                    if (
                        (int) $productSet->product_id !== (int) $product->id
                        || ! $product->category?->supportsProductSets()
                        || $cartItem['is_free']
                    ) {
                        throw ValidationException::withMessages(['cart_data' => 'The selected set does not belong to this product or cannot be sold free.']);
                    }

                    $bundleItem = $productSet->items->firstWhere('product_id', $product->id);
                    if ($productSet->items->count() !== 1 || ! $bundleItem) {
                        throw ValidationException::withMessages([
                            'cart_data' => "The set {$productSet->name} must contain only its parent product.",
                        ]);
                    }
                    $components = collect([
                        (object) [
                            'product_id' => $product->id,
                            'quantity' => (int) $bundleItem->quantity,
                            'product' => $product,
                        ],
                    ]);
                    $linePrice = (float) $productSet->set_price;
                } else {
                    $components = collect([(object) ['product_id' => $product->id, 'quantity' => 1, 'product' => $product]]);
                    $linePrice = $cartItem['is_free'] ? 0 : (float) ($product->sale_price ?? $product->price);
                }

                foreach ($components as $component) {
                    $componentId = (int) $component->product_id;
                    $componentProduct = $products->get($componentId);
                    if (! $componentProduct) {
                        $componentProduct = Product::find($componentId);
                    }
                    if (! $componentProduct) {
                        throw ValidationException::withMessages(['cart_data' => 'A product included in the selected set no longer exists.']);
                    }
                    $requestedQuantities->put(
                        $componentId,
                        $requestedQuantities->get($componentId, 0) + ((int) $component->quantity * (int) $cartItem['quantity'])
                    );
                }

                $lines->push([
                    'product_id' => (int) $product->id,
                    'product_set_id' => $productSet?->id,
                    'set_name' => $productSet?->name,
                    'quantity' => (int) $cartItem['quantity'],
                    'price' => $linePrice,
                    'total' => $linePrice * (int) $cartItem['quantity'],
                ]);

                if (
                    ! $discountRule
                    || (
                        (! $discountRule->category_id || (int) $discountRule->category_id === (int) $product->category_id)
                        && (
                            ! $discountRule->applicable_condition
                            || mb_strtolower(trim((string) $discountRule->applicable_condition))
                                === mb_strtolower(trim((string) $product->condition))
                        )
                    )
                ) {
                    $eligibleSubtotal += $linePrice * (int) $cartItem['quantity'];
                }
            }

            $subtotal = $lines->sum('total');
            $authorizedBy = null;
            if ($discountRule) {
                if ($subtotal < (float) $discountRule->min_purchase || $eligibleSubtotal <= 0) {
                    throw ValidationException::withMessages([
                        'discount_id' => 'The cart does not meet the selected discount rule requirements.',
                    ]);
                }
                $appliedDiscount = $discountRule->discount_type === 'percentage'
                    ? $eligibleSubtotal * (float) $discountRule->discount_value / 100
                    : (float) $discountRule->discount_value;
                $appliedDiscount = min($appliedDiscount, $eligibleSubtotal);
            } else {
                if ($discount > $subtotal) {
                    throw ValidationException::withMessages(['discount' => 'The manual discount cannot exceed the subtotal.']);
                }
                $appliedDiscount = $discount;
            }

            if (! $discountRule && $isSuki && $appliedDiscount === 0.0) {
                $appliedDiscount = $subtotal * 0.10;
            }

            $manualLimitPercent = max(0, (float) config('pos.manual_discount_limit_percent', 10));
            if (! $discountRule && $discount > $subtotal * $manualLimitPercent / 100) {
                $authorizer = $authorizationEmail
                    ? User::where('email', $authorizationEmail)
                        ->whereIn('role', ['owner', 'manager'])
                        ->first()
                    : null;

                if (! $authorizer || ! $authorizationPassword || ! Hash::check($authorizationPassword, $authorizer->password)) {
                    throw ValidationException::withMessages([
                        'authorization_email' => 'A valid owner or manager authorization is required for this discount amount.',
                    ]);
                }

                $authorizedBy = $authorizer->id;
            }

            $appliedDiscount = min($appliedDiscount, $subtotal);
            $totalAmount = $subtotal - $appliedDiscount;

            if ($moneyReceived < $totalAmount) {
                throw ValidationException::withMessages(['money_received' => 'Insufficient cash amount provided.']);
            }

            $change = $moneyReceived - $totalAmount;
            $inventories = Inventory::whereIn('product_id', $requestedQuantities->keys())
                ->where('branch_id', $branchId)
                ->orderBy('product_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('product_id');

            foreach ($requestedQuantities as $productId => $requestedQuantity) {
                $inventory = $inventories->get($productId);
                if (! $inventory || $inventory->current_stock < $requestedQuantity) {
                    $name = $products->get($productId)?->name ?? Product::find($productId)?->name ?? 'A set component';
                    $available = (int) ($inventory?->current_stock ?? 0);
                    throw ValidationException::withMessages([
                        'cart_data' => "Insufficient stock for {$name}. Required: {$requestedQuantity}; available: {$available}.",
                    ]);
                }
            }

            $sale = Sale::create([
                'user_id' => Auth::id(),
                'branch_id' => $branchId,
                'order_type' => 'walk-in',
                'subtotal' => $subtotal,
                'discount' => $appliedDiscount,
                'discount_id' => $discountRule?->id,
                'discount_authorized_by' => $authorizedBy,
                'total_amount' => $totalAmount,
                'money_received' => $moneyReceived,
                'change' => $change,
                'is_suki' => $isSuki,
            ]);

            foreach ($lines as $line) {
                $sale->items()->create($line);
            }

            foreach ($requestedQuantities as $productId => $requestedQuantity) {
                $inventory = $inventories->get($productId);
                $inventory->update([
                    'current_stock' => $inventory->current_stock - $requestedQuantity,
                ]);
            }

        });

        return redirect()->route('staff.sales.pos', ['clear_cart' => 'true'])
            ->with('success', 'Sale completed successfully.');
    }
}