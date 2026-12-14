<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Category;
use App\Models\Branch;
use App\Models\Inventory;
use App\Models\LocationTag;
use App\Models\ProductSet;
use App\Models\SaleItem;
use App\Services\ProductSetPhotoManager;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function __construct(private ProductSetPhotoManager $productSetPhotos)
    {
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        
        $validated = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'location_tag' => ['nullable', 'string', 'max:255'],
            'selling_option' => ['nullable', 'in:individual,set_available'],
        ]);
        $branchId = $validated['branch_id'] ?? null;

        $query = Product::with([
            'category',
            'inventories.branch',
            'images',
            'locationTag',
            'sets' => fn ($setQuery) => $setQuery
                ->with(['items.product']),
        ])
            ->addSelect([
                'last_sold_at' => SaleItem::query()
                    ->select('sales.created_at')
                    ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                    ->whereColumn('sale_items.product_id', 'products.id')
                    ->orderByDesc('sales.created_at')
                    ->orderByDesc('sale_items.id')
                    ->limit(1),
            ])
            // Idinaragdag natin ito para ma-compute ang total stock ng product
            ->withSum(['inventories' => function($q) use ($branchId) {
                if ($branchId) {
                    $q->where('branch_id', $branchId);
                }
            }], 'current_stock');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                ->orWhere('sku', 'like', "%{$search}%")
                ->orWhere('location', 'like', "%{$search}%")
                ->orWhereHas('locationTag', fn ($tagQuery) => $tagQuery->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if (!empty($validated['location_tag'])) {
            $query->where(function ($locationQuery) use ($validated) {
                $locationQuery->where('location', $validated['location_tag'])
                    ->orWhereHas('locationTag', fn ($tagQuery) => $tagQuery->where('name', $validated['location_tag']));
            });
        }

        if (($validated['selling_option'] ?? null) === 'set_available') {
            $query->whereBundleAvailableAtBranch($branchId);
        } elseif (($validated['selling_option'] ?? null) === 'individual') {
            $query->whereNoBundleAvailableAtBranch($branchId);
        }

        if ($branchId) {
            $query->whereHas('inventories', function ($q) use ($branchId) {
                $q->where('branch_id', $branchId);
            });
        }

        // Pagsasaayos ng pag-sort: Mauuna ang may stock (> 0), at mapupunta sa dulo ang sold out (0 stock)
        if ($branchId !== null) {
            $query->orderByRaw(
                '(SELECT COALESCE(SUM(current_stock), 0) FROM inventories WHERE inventories.product_id = products.id AND branch_id = ?) DESC',
                [$branchId]
            );
        } else {
            $query->orderByRaw(
                '(SELECT COALESCE(SUM(current_stock), 0) FROM inventories WHERE inventories.product_id = products.id) DESC'
            );
        }

        $products = $query
            ->latest('created_at')
            ->paginate(10)
            ->appends($request->query());

        $categories = Category::all();
        $branches = Branch::all();
        $componentProducts = Product::orderBy('name')->get(['id', 'name', 'sku', 'price']);
        $locationTags = LocationTag::orderBy('name')->pluck('name');

        return view('owner.product', compact('products', 'user', 'categories', 'branches', 'componentProducts', 'locationTags'));
    }

    public function stockManagement(Request $request)
    {
        $user = Auth::user();
        $branchId = $request->input('branch_id', 1);
        $query = Inventory::with(['product.category', 'product.images', 'product.locationTag', 'branch'])
                          ->whereHas('product');

        if ($branchId !== '') {
            $query->where('branch_id', $branchId);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->whereHas('product', function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->whereHas('product', function($q) use ($request) {
                $q->where('category_id', $request->category_id);
            });
        }

        if ($request->filled('condition')) {
            $query->whereHas('product', function($q) use ($request) {
                $q->where('condition', $request->condition);
            });
        }

        $stocks = $query
            ->join('products', 'inventories.product_id', '=', 'products.id')
            ->select('inventories.*')
            ->orderBy('products.created_at', 'desc')
            ->orderBy('inventories.id', 'desc')
            ->paginate(10)
            ->withQueryString();

        $categories = Category::all();
        $branches = Branch::orderBy('branch_name')->get();
        $conditions = Product::whereNotNull('condition')
            ->where('condition', '!=', '')
            ->select('condition')
            ->distinct()
            ->orderBy('condition')
            ->pluck('condition');
        $totalProductsQuery = Product::whereHas('inventories');
        if ($branchId !== '') {
            $totalProductsQuery->whereHas('inventories', function ($inventoryQuery) use ($branchId) {
                $inventoryQuery->where('branch_id', $branchId);
            });
        }
        $totalProducts = $totalProductsQuery->count();

        return view('owner.stock', compact('stocks', 'user', 'categories', 'branches', 'conditions', 'totalProducts'));
    }

    public function allStocks(Request $request)
    {
        $filters = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'stock_level' => ['nullable', 'in:in_stock,out_of_stock'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $query = Product::with(['category', 'locationTag', 'inventories.branch']);

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['branch_id'])) {
            $query->whereHas('inventories', fn ($inventoryQuery) => $inventoryQuery->where('branch_id', $filters['branch_id']));
        }

        if (!empty($filters['stock_level'])) {
            $stockQuery = fn ($inventoryQuery) => $inventoryQuery
                ->where('current_stock', '>', 0)
                ->when(!empty($filters['branch_id']), fn ($branchQuery) => $branchQuery->where('branch_id', $filters['branch_id']));
            match ($filters['stock_level']) {
                'in_stock' => $query->whereHas('inventories', $stockQuery),
                'out_of_stock' => $query->whereDoesntHave('inventories', $stockQuery),
                default => null,
            };
        }

        $products = $query->orderBy('name')->paginate(15)->withQueryString();
        $branches = Branch::orderBy('branch_name')->get();

        return view('owner.stock_all', compact('products', 'branches'));
    }

    public function store(Request $request)
{
    // 1. Validate ang mga input
    $request->validate([
        'name' => 'required|string|max:255',
        'category_id' => 'required|exists:categories,id',
        'supplier_price' => 'required|numeric|min:0',
        'sale_price' => 'required|numeric|min:0',
        'condition' => 'nullable|string|max:255',
        'location' => 'nullable|string|max:255',
        'production_date' => 'nullable|date',
        'remarks' => 'nullable|string',
        'stock' => 'required|array',
        'stock.*' => 'required|integer|min:0',
        'images' => 'nullable|array|max:10',
        'images.*' => 'image|mimes:jpeg,png,jpg,gif,webp|max:2048',
    ]);
    $setOptions = $this->validateSetOptions($request);

    try {
        DB::beginTransaction();

        $imageName = null;
        $uploadedImages = $request->file('images', []);
        if ($uploadedImages) {
            $imageName = Str::uuid() . '.' . $uploadedImages[0]->getClientOriginalExtension();
            $uploadedImages[0]->move(public_path('images/products'), $imageName);
        }

        $product = Product::create([
            'name' => $request->name,
            'sku' => 'PRD-' . Str::upper(Str::random(10)),
            'category_id' => $request->category_id,
            'price' => $request->sale_price,
            'supplier_price' => $request->supplier_price,
            'sale_price' => $request->sale_price,
            'image' => $imageName,
            'condition' => $request->condition,
            'location' => $request->location,
            'production_date' => $request->production_date,
            'remarks' => $request->remarks,
        ]);
        $this->syncLocationTag($product, $request->input('location'));

        foreach ($uploadedImages as $index => $image) {
            if ($index === 0) {
                continue;
            }

            $additionalImageName = Str::uuid() . '.' . $image->getClientOriginalExtension();
            $image->move(public_path('images/products'), $additionalImageName);
            ProductImage::create([
                'product_id' => $product->id,
                'image' => $additionalImageName,
            ]);
        }


        foreach ($request->input('stock', []) as $branchId => $currentStock) {
            Inventory::create([
                'product_id' => $product->id,
                'branch_id' => $branchId,
                'current_stock' => $currentStock,
            ]);
        }

        $this->syncSetOptions($product, $setOptions);

        DB::commit();

        return redirect()->route('owner.product')->with('success', 'Product added successfully!');

    } catch (\Exception $e) {
        DB::rollBack();
        return redirect()->back()->withErrors(['error' => 'Error saving product: ' . $e->getMessage()])->withInput();
    }
}
    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'supplier_price' => 'required|numeric|min:0',
            'sale_price' => 'required|numeric|min:0',
            'condition' => 'nullable|string|max:255',
            'location' => 'nullable|string|max:255',
            'production_date' => 'nullable|date',
            'remarks' => 'nullable|string',
            'stock' => 'required|array',
            'stock.*' => 'required|integer|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'images' => 'nullable|array|max:10',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ]);
        $setOptions = $this->validateSetOptions($request, (int) $product->id);

        try {
            DB::beginTransaction();

            $imageName = $product->image;
            if ($request->hasFile('image')) {
                if ($imageName && file_exists(public_path('images/products/' . $imageName))) {
                    @unlink(public_path('images/products/' . $imageName));
                }

                $image = $request->file('image');
                $imageName = time() . '_' . $image->getClientOriginalName();
                $image->move(public_path('images/products'), $imageName);
            }

            foreach ($request->file('images', []) as $image) {
                $additionalImageName = Str::uuid() . '.' . $image->getClientOriginalExtension();
                $image->move(public_path('images/products'), $additionalImageName);
                ProductImage::create([
                    'product_id' => $product->id,
                    'image' => $additionalImageName,
                ]);
            }

            // Product details lang ang iu-update
            $product->update([
                'name' => $request->name,
                'category_id' => $request->category_id,
                'price' => $request->sale_price,
                'supplier_price' => $request->supplier_price,
                'sale_price' => $request->sale_price,
                'image' => $imageName,
                'condition' => $request->condition,
                'location' => $request->location,
                'production_date' => $request->production_date,
                'remarks' => $request->remarks,
            ]);
            $this->syncLocationTag($product, $request->input('location'));

            foreach ($request->input('stock', []) as $branchId => $currentStock) {
                Inventory::updateOrCreate(
                    ['product_id' => $product->id, 'branch_id' => $branchId],
                    ['current_stock' => $currentStock]
                );
            }

            $this->syncSetOptions($product, $setOptions);

            DB::commit();

            return redirect()->back()->with('success', 'Product details updated successfully!');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withErrors(['error' => 'May nangyaring mali sa pag-update: ' . $e->getMessage()])->withInput();
        }
    }

    private function validateSetOptions(Request $request, ?int $parentProductId = null): array
    {
        if (! $request->boolean('set_options_enabled')) {
            return [];
        }

        $validated = $request->validate([
            'set_options' => ['required', 'array', 'min:1', 'max:10'],
            'set_options.*.id' => ['nullable', 'integer'],
            'set_options.*.name' => ['required', 'string', 'max:150'],
            'set_options.*.description' => ['nullable', 'string', 'max:2000'],
            'set_options.*.set_price' => ['required', 'numeric', 'min:0'],
            'set_options.*.items_per_bundle' => ['required', 'integer', 'min:1', 'max:999'],
            'set_options.*.images' => ['nullable', 'array', 'max:10'],
            'set_options.*.images.*' => ['image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048'],
        ]);

        $setOptions = $validated['set_options'] ?? [];
        $existingSetIds = $parentProductId === null
            ? collect()
            : ProductSet::where('product_id', $parentProductId)->pluck('id')->map(fn ($id) => (int) $id);
        $submittedSetIds = collect();

        foreach ($setOptions as $index => $setOption) {
            if (isset($setOption['id'])) {
                $setId = (int) $setOption['id'];
                if ($parentProductId === null || ! $existingSetIds->contains($setId)) {
                    throw ValidationException::withMessages([
                        "set_options.{$index}.id" => 'The selected set does not belong to this product.',
                    ]);
                }
                if ($submittedSetIds->contains($setId)) {
                    throw ValidationException::withMessages([
                        "set_options.{$index}.id" => 'A set option may only be submitted once.',
                    ]);
                }
                $submittedSetIds->push($setId);
            }

        }

        return $setOptions;
    }

    private function syncSetOptions(Product $product, array $setOptions): void
    {
        $existingSets = $product->sets()->get()->keyBy('id');
        $retainedSetIds = [];

        foreach ($setOptions as $setOption) {
            $productSet = isset($setOption['id'])
                ? $existingSets->get((int) $setOption['id'])
                : null;

            if ($productSet) {
                $productSet->update([
                    'name' => $setOption['name'],
                    'description' => $setOption['description'] ?? null,
                    'set_price' => $setOption['set_price'],
                ]);
            } else {
                $productSet = $product->sets()->create([
                    'name' => $setOption['name'],
                    'description' => $setOption['description'] ?? null,
                    'set_price' => $setOption['set_price'],
                ]);
            }

            $this->productSetPhotos->sync($productSet, $setOption['images'] ?? []);
            $productSet->items()->delete();
            $productSet->items()->create([
                'product_id' => $product->id,
                'quantity' => (int) $setOption['items_per_bundle'],
            ]);
            $retainedSetIds[] = (int) $productSet->id;
        }

        foreach ($existingSets->except($retainedSetIds) as $removedSet) {
            $this->productSetPhotos->delete($removedSet);
            $removedSet->delete();
        }
    }

    private function syncLocationTag(Product $product, ?string $location): void
    {
        $name = trim((string) $location);
        $tag = $name === '' ? null : LocationTag::firstOrCreate(['name' => $name]);

        $product->forceFill(['location_tag_id' => $tag?->id])->save();
    }
}