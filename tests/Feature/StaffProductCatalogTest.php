<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffProductCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_filter_catalog_by_name_category_and_storage_location(): void
    {
        [$staff, $product, $branch] = $this->makeCatalogProduct();
        $otherProduct = Product::forceCreate([
            'name' => 'Ceramic Vase',
            'sku' => 'VASE-' . uniqid(),
            'category_id' => $product->category_id,
            'price' => 750,
            'location' => 'Shelf 2',
        ]);
        Inventory::create([
            'branch_id' => $branch->id,
            'product_id' => $otherProduct->id,
            'current_stock' => 2,
        ]);
        $otherCategory = Category::forceCreate(['name' => 'Furniture']);
        $otherCategoryProduct = Product::forceCreate([
            'name' => 'Ceramic Tray',
            'sku' => 'TRAY-' . uniqid(),
            'category_id' => $otherCategory->id,
            'price' => 900,
            'location' => 'Cabinet 3',
        ]);
        Inventory::create([
            'branch_id' => $branch->id,
            'product_id' => $otherCategoryProduct->id,
            'current_stock' => 1,
        ]);

        $this->actingAs($staff)
            ->get(route('staff.products.index', [
                'search' => 'Ceramic',
                'category_id' => $product->category_id,
                'location' => 'Cabinet 3',
            ]))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('Cabinet 3')
            ->assertSee('Added to catalog')
            ->assertDontSee($otherProduct->name)
            ->assertDontSee($otherCategoryProduct->name);
    }

    public function test_staff_can_only_view_products_and_stock_from_their_branch(): void
    {
        [$staff, $product, $branch] = $this->makeCatalogProduct();
        $otherProduct = Product::forceCreate([
            'name' => 'Other branch product',
            'sku' => 'OTHER-' . uniqid(),
            'category_id' => $product->category_id,
            'price' => 100,
        ]);
        Inventory::create([
            'branch_id' => Branch::forceCreate(['branch_name' => 'Other Branch'])->id,
            'product_id' => $otherProduct->id,
            'current_stock' => 3,
        ]);

        $this->actingAs($staff)
            ->get(route('staff.products.index'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertDontSee($otherProduct->name);

        $this->get(route('staff.products.show', $otherProduct->id))->assertNotFound();

        $this->get(route('staff.products.show', $product->id))
            ->assertOk()
            ->assertSee($branch->branch_name)
            ->assertSee('5 units');
    }

    private function makeCatalogProduct(): array
    {
        $branch = Branch::forceCreate(['branch_name' => 'Main Branch']);
        $staff = User::factory()->create([
            'branch_id' => $branch->id,
            'role' => 'staff',
        ]);
        $category = Category::forceCreate(['name' => 'Ceramics']);
        $product = Product::forceCreate([
            'name' => 'Japanese Ceramic Plate',
            'sku' => 'CERAMIC-' . uniqid(),
            'category_id' => $category->id,
            'price' => 500,
            'condition' => 'Good',
            'location' => 'Cabinet 3',
        ]);
        Inventory::create([
            'branch_id' => $branch->id,
            'product_id' => $product->id,
            'current_stock' => 5,
        ]);

        return [$staff, $product, $branch];
    }
}
