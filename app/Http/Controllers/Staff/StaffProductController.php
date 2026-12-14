<?php
namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Product;
use App\Models\Category;
use App\Models\LocationTag;

class StaffProductController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'location' => ['nullable', 'string', 'max:255'],
            'selling_option' => ['nullable', 'in:individual,set_available'],
        ]);
        $branchId = $user->branch_id;

        $query = Product::with([
            'category',
            'images',
            'sets.items',
            'locationTag',
            'inventories' => function ($query) use ($branchId) {
                if ($branchId) {
                    $query->where('branch_id', $branchId);
                }
                $query->with('branch');
            }
        ]);

        if (!empty($validated['search'])) {
            $search = trim($validated['search']);
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if (!empty($validated['category_id'])) {
            $query->where('category_id', $validated['category_id']);
        }

        if (!empty($validated['location'])) {
            $query->where(function ($locationQuery) use ($validated) {
                $locationQuery->where('location', $validated['location'])
                    ->orWhereHas('locationTag', fn ($tagQuery) => $tagQuery->where('name', $validated['location']));
            });
        }

        if (($validated['selling_option'] ?? null) === 'set_available') {
            $query->whereBundleAvailableAtBranch($branchId);
        } elseif (($validated['selling_option'] ?? null) === 'individual') {
            $query->whereNoBundleAvailableAtBranch($branchId);
        }

        if ($branchId) {
            $query->whereHas('inventories', function ($query) use ($branchId) {
                $query->where('branch_id', $branchId);
            });
        }

        $products = $query->orderBy('name')->paginate(12)->withQueryString();
        $categories = Category::orderBy('name')->get();
        $locationTags = LocationTag::orderBy('name')->pluck('name');

        return view('staff.products.index', compact('products', 'categories', 'locationTags', 'user'));
    }

    public function show($id)
    {
        $user = Auth::user();
        $branchId = $user->branch_id;

        $query = Product::with([
            'category',
            'images',
            'sets.items',
            'locationTag',
            'inventories' => function ($query) use ($branchId) {
                if ($branchId) {
                    $query->where('branch_id', $branchId);
                }
                $query->with('branch');
            },
        ]);

        if ($branchId) {
            $query->whereHas('inventories', function ($query) use ($branchId) {
                $query->where('branch_id', $branchId);
            });
        }

        $product = $query->findOrFail($id);

        return view('staff.products.show', compact('product', 'user'));
    }
}