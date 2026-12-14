<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Product;
use App\Models\Category;
use App\Models\Discount;
use App\Models\LocationTag;

class PosController extends Controller
{
    public function index(Request $request)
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
            'images',
            'locationTag',
            'inventories' => function ($query) use ($branchId) {
                $query->where('branch_id', $branchId);
            },
            'sets.items',
        ]);

        // Search by product name, SKU, or location.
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

        // Category filter galing sa database
        if (!empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (!empty($filters['location_tag'])) {
            $query->where(function ($locationQuery) use ($filters) {
                $locationQuery->where('location', $filters['location_tag'])
                    ->orWhereHas('locationTag', fn ($tagQuery) => $tagQuery->where('name', $filters['location_tag']));
            });
        }

        // Gamitin ang subquery o branch filter direkta sa inventories para sigurado
        $query->whereHas('inventories', function($q) use ($branchId) {
            $q->where('branch_id', $branchId)
                ->where('current_stock', '>', 0);
        });

        $products = $query->orderBy('sku', 'asc')->paginate(12)->appends($request->query());
        $categories = Category::all();
        $locationTags = LocationTag::orderBy('name')->pluck('name');
        $discounts = Discount::active()->orderBy('name')->get();

        return view('staff.sales.pos', compact('products', 'categories', 'user', 'locationTags', 'discounts'));
    }
}