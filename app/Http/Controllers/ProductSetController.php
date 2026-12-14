<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductSet;
use App\Services\ProductSetPhotoManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProductSetController extends Controller
{
    public function __construct(private ProductSetPhotoManager $productSetPhotos)
    {
    }

    public function index(Product $product)
    {
        $user = Auth::user();
        $branchId = $user->role === 'staff' ? $user->branch_id : null;
        abort_unless($user->role === 'owner' || $branchId, 403, 'Your staff account must be assigned to a branch.');
        $product->load([
            'category',
            'images',
            'locationTag',
            'inventories.branch',
            'sets.items',
        ]);
        if ($branchId) {
            $product->setRelation('inventories', $product->inventories->where('branch_id', $branchId)->values());
        }

        $routePrefix = $user->role === 'owner' ? 'owner' : 'staff';
        $backUrl = $user->role === 'owner'
            ? route('owner.product')
            : route('staff.products.show', $product);

        return view('product_sets.index', compact('product', 'routePrefix', 'backUrl'));
    }

    public function create(Product $product)
    {
        abort_unless(Auth::user()->role === 'owner' || Auth::user()->branch_id, 403, 'Your staff account must be assigned to a branch.');
        $productSet = null;
        $routePrefix = Auth::user()->role === 'owner' ? 'owner' : 'staff';
        $formAction = route("{$routePrefix}.product-sets.store", $product);
        $formMethod = 'POST';
        $backUrl = route("{$routePrefix}.product-sets.index", $product);

        return view('product_sets.form', compact(
            'product',
            'productSet',
            'routePrefix',
            'formAction',
            'formMethod',
            'backUrl'
        ));
    }

    public function store(Request $request, Product $product)
    {
        $validated = $this->validateSet($request);

        $productSet = DB::transaction(function () use ($validated, $product) {
            $productSet = $product->sets()->create([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'set_price' => $validated['set_price'],
            ]);
            $this->syncItems($productSet, (int) $validated['items_per_bundle']);
            $this->productSetPhotos->sync($productSet, $validated['images'] ?? []);

            return $productSet;
        });

        return redirect()
            ->route($this->routePrefix() . '.product-sets.index', $product)
            ->with('success', "{$productSet->name} was created.");
    }

    public function edit(ProductSet $productSet)
    {
        $productSet->load(['product.category', 'items']);
        $product = $productSet->product;

        $routePrefix = $this->routePrefix();
        $formAction = route("{$routePrefix}.product-sets.update", $productSet);
        $formMethod = 'PUT';
        $backUrl = route("{$routePrefix}.product-sets.index", $product);

        return view('product_sets.form', compact(
            'product',
            'productSet',
            'routePrefix',
            'formAction',
            'formMethod',
            'backUrl'
        ));
    }

    public function update(Request $request, ProductSet $productSet)
    {
        $productSet->load('product.category');
        $product = $productSet->product;
        $validated = $this->validateSet($request);

        DB::transaction(function () use ($validated, $productSet) {
            $productSet->update([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'set_price' => $validated['set_price'],
            ]);
            $this->syncItems($productSet, (int) $validated['items_per_bundle']);
            $this->productSetPhotos->sync($productSet, $validated['images'] ?? []);
        });

        return redirect()
            ->route($this->routePrefix() . '.product-sets.index', $product)
            ->with('success', "{$productSet->name} was updated.");
    }

    public function destroy(ProductSet $productSet)
    {
        $productSet->load('product.category');
        $product = $productSet->product;
        $this->productSetPhotos->delete($productSet);
        $productSet->delete();

        return redirect()
            ->route($this->routePrefix() . '.product-sets.index', $product)
            ->with('success', 'Set option was removed.');
    }

    private function validateSet(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'set_price' => ['required', 'numeric', 'min:0'],
            'items_per_bundle' => ['required', 'integer', 'min:1', 'max:999'],
            'images' => ['nullable', 'array', 'max:10'],
            'images.*' => ['image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048'],
        ]);
    }

    private function syncItems(ProductSet $productSet, int $itemsPerBundle): void
    {
        $productSet->items()->delete();
        $productSet->items()->create([
            'product_id' => $productSet->product_id,
            'quantity' => $itemsPerBundle,
        ]);
    }

    private function routePrefix(): string
    {
        return Auth::user()->role === 'owner' ? 'owner' : 'staff';
    }

}
