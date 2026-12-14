<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductSet;
use App\Models\ProductSetItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use App\Services\ProductSetPhotoManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ProductSetsTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_product_category_supports_bundles(): void
    {
        $this->assertTrue(Category::forceCreate(['name' => ' cHaIr '])->supportsProductSets());
        $this->assertTrue(Category::forceCreate(['name' => 'TABLE'])->supportsProductSets());
        $this->assertTrue(Category::forceCreate(['name' => 'Ceramics'])->supportsProductSets());
        $this->assertTrue(Category::forceCreate(['name' => 'Furniture'])->supportsProductSets());
    }

    public function test_staff_can_view_bundle_availability_for_their_branch(): void
    {
        [$staff, $parent, $component, $branch] = $this->makeProducts();
        $set = $this->makeSet($parent, $component, 2, 400);
        $set->update(['photos' => ['bundle-photo.jpg']]);
        $parent->update(['location' => 'Warehouse - Rack 2']);

        $this->actingAs($staff)
            ->get(route('staff.product-sets.index', $parent))
            ->assertOk()
            ->assertSee($set->name)
            ->assertSee('Main Branch')
            ->assertSee('5 pcs / 2 bundles')
            ->assertSee('Warehouse - Rack 2')
            ->assertSee('images/product-sets/bundle-photo.jpg');
    }

    public function test_staff_can_upload_set_photos_and_view_them_in_the_gallery(): void
    {
        [$staff, $parent, $component] = $this->makeProducts();
        $set = $this->makeSet($parent, $component, 2, 400);

        try {
            $this->actingAs($staff)
                ->put(route('staff.product-sets.update', $set), [
                    'name' => $set->name,
                    'set_price' => $set->set_price,
                    'items_per_bundle' => 4,
                    'images' => [UploadedFile::fake()->image('bundle.jpg')],
                ])
                ->assertRedirect(route('staff.product-sets.index', $parent));

            $storedSet = $set->fresh();
            $this->assertCount(1, $storedSet->photos);
            $this->assertFileExists(public_path('images/product-sets/' . $storedSet->photos[0]));

            $this->get(route('staff.product-sets.index', $parent))
                ->assertOk()
                ->assertSee('images/product-sets/' . $storedSet->photos[0]);
        } finally {
            $storedSet = $set->fresh();
            if ($storedSet) {
                app(ProductSetPhotoManager::class)->delete($storedSet);
            }
        }
    }

    public function test_staff_can_create_a_bundle_with_items_per_bundle(): void
    {
        [$staff, $parent, $component] = $this->makeProducts();

        $this->actingAs($staff)
            ->post(route('staff.product-sets.store', $parent), [
                'name' => 'Chair and plate set',
                'set_price' => 400,
                'items_per_bundle' => 3,
            ])
            ->assertRedirect(route('staff.product-sets.index', $parent));

        $set = ProductSet::sole();
        $this->assertSame(1, $set->items()->count());
        $this->assertSame((int) $parent->id, (int) $set->items()->sole()->product_id);
        $this->assertSame(3, $set->itemsPerBundle);
    }

    public function test_set_create_and_edit_forms_support_optional_photos(): void
    {
        [$staff, $parent, $component] = $this->makeProducts();
        $set = $this->makeSet($parent, $component, 2, 400);

        $this->actingAs($staff)
            ->get(route('staff.product-sets.create', $parent))
            ->assertOk()
            ->assertSee('Set Photos (optional)')
            ->assertSee('items_per_bundle')
            ->assertSee('images[]');

        $this->get(route('staff.product-sets.edit', $set))
            ->assertOk()
            ->assertSee('Uploading new photos replaces the current set photos.');
    }

    public function test_owner_can_access_set_management_for_an_eligible_product(): void
    {
        [, $parent, $component] = $this->makeProducts();
        $this->makeSet($parent, $component, 2, 400);
        $owner = User::factory()->create(['role' => 'owner']);

        $this->actingAs($owner)
            ->get(route('owner.product-sets.index', $parent))
            ->assertOk()
            ->assertSee('Chair and plate set')
            ->assertSee('Add set option');
    }

    public function test_owner_product_page_renders_the_set_toggle_and_list_filters(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);

        $this->actingAs($owner)
            ->get(route('owner.product'))
            ->assertOk()
            ->assertSee('Enable Bundle Pricing')
            ->assertSee('location_tag')
            ->assertSee('selling_option');
    }

    public function test_owner_product_list_filters_by_location_and_set_availability(): void
    {
        [, $parent, $component] = $this->makeProducts();
        $parent->update(['location' => 'Warehouse - Rack 2']);
        $this->makeSet($parent, $component, 2, 400);
        $owner = User::factory()->create(['role' => 'owner']);

        $this->actingAs($owner)
            ->get(route('owner.product', [
                'location_tag' => 'Warehouse - Rack 2',
                'selling_option' => 'set_available',
            ]))
            ->assertOk()
            ->assertViewHas('products', fn ($products) => $products->count() === 1
                && (int) $products->first()->id === (int) $parent->id);
    }

    public function test_owner_can_create_product_with_bundle_quantity_from_product_form(): void
    {
        [$staff, , $component, $branch] = $this->makeProducts();
        $owner = User::factory()->create(['role' => 'owner']);
        $category = Category::where('name', 'Chair')->firstOrFail();

        $this->actingAs($owner)
            ->post(route('owner.product.store'), [
                'name' => 'Dining Chair',
                'category_id' => $category->id,
                'supplier_price' => 100,
                'sale_price' => 250,
                'stock' => [$branch->id => 4],
                'set_options_enabled' => '1',
                'set_options' => [[
                    'name' => 'Chair and plate set',
                    'set_price' => 300,
                    'items_per_bundle' => 4,
                ]],
            ])
            ->assertRedirect(route('owner.product'));

        $product = Product::where('name', 'Dining Chair')->firstOrFail();
        $set = $product->sets()->sole();
        $this->assertSame(4, $set->itemsPerBundle);
        $this->assertSame((int) $product->id, (int) $set->items()->sole()->product_id);
        $this->assertSame(4, (int) $product->inventories()->where('branch_id', $branch->id)->sole()->current_stock);
    }

    public function test_owner_bundle_form_allows_setting_items_per_bundle(): void
    {
        [, $parent, $component] = $this->makeProducts();
        $owner = User::factory()->create(['role' => 'owner']);
        $branch = $parent->inventories()->firstOrFail()->branch;

        $this->actingAs($owner)
            ->get(route('owner.product-sets.create', $parent))
            ->assertOk()
            ->assertSee('Items per bundle')
            ->assertSee('items_per_bundle');
    }

    public function test_staff_can_create_bundle_with_required_item_count(): void
    {
        [$staff, $parent, $component, $branch] = $this->makeProducts();

        $this->actingAs($staff)
            ->post(route('staff.product-sets.store', $parent), [
                'name' => 'Staff bundle',
                'set_price' => 400,
                'items_per_bundle' => 2,
            ])
            ->assertRedirect(route('staff.product-sets.index', $parent));

        $set = ProductSet::sole();
        $this->assertSame(2, $set->itemsPerBundle);
    }

    public function test_bundle_availability_and_checkout_use_each_branch_single_stock(): void
    {
        [$mainStaff, $parent, $component, $mainBranch, $mainInventory] = $this->makeProducts(parentStock: 3);
        $jubanBranch = Branch::forceCreate(['branch_name' => 'Juban Branch']);
        $masbateBranch = Branch::forceCreate(['branch_name' => 'Masbate Branch']);
        $jubanStaff = User::factory()->create([
            'branch_id' => $jubanBranch->id,
            'role' => 'staff',
        ]);
        Inventory::create(['branch_id' => $jubanBranch->id, 'product_id' => $parent->id, 'current_stock' => 10]);
        Inventory::create(['branch_id' => $masbateBranch->id, 'product_id' => $parent->id, 'current_stock' => 12]);
        $set = $this->makeSet($parent, $component, 4, 400);

        $owner = User::factory()->create(['role' => 'owner']);
        $this->actingAs($owner)
            ->get(route('owner.product-sets.index', $parent))
            ->assertOk()
            ->assertSee($set->name)
            ->assertSee('3 pcs / 0 bundles')
            ->assertSee('10 pcs / 2 bundles')
            ->assertSee('12 pcs / 3 bundles');

        $this->actingAs($mainStaff)
            ->get(route('staff.pos'))
            ->assertOk()
            ->assertSee($set->name)
            ->assertSee('&quot;quantity&quot;:4', false)
            ->assertSee('&quot;stock&quot;:3', false);

        $this->actingAs($mainStaff)
            ->from('/staff/pos')
            ->post(route('staff.sales.store'), [
                'cart_data' => json_encode([[
                    'id' => $parent->id,
                    'quantity' => 1,
                    'product_set_id' => $set->id,
                ]]),
                'money_received' => 400,
            ])
            ->assertRedirect('/staff/pos')
            ->assertSessionHasErrors('cart_data');

        $this->assertSame(3, (int) $mainInventory->fresh()->current_stock);
        $this->assertSame(0, Sale::count());

        $this->actingAs($jubanStaff)
            ->post(route('staff.sales.store'), [
                'cart_data' => json_encode([[
                    'id' => $parent->id,
                    'quantity' => 2,
                    'product_set_id' => $set->id,
                ]]),
                'money_received' => 800,
            ])
            ->assertRedirect(route('staff.sales.pos', ['clear_cart' => 'true']));

        $this->assertSame(2, (int) $parent->inventories()->where('branch_id', $jubanBranch->id)->sole()->current_stock);
    }

    public function test_pos_exposes_set_options_for_an_eligible_product(): void
    {
        [$staff, $parent, $component] = $this->makeProducts();
        $set = $this->makeSet($parent, $component, 2, 400);

        $this->actingAs($staff)
            ->get(route('staff.pos'))
            ->assertOk()
            ->assertSee('Choose how to add this product')
            ->assertSee($set->name)
            ->assertSee('&quot;quantity&quot;:2', false);
    }

    public function test_staff_product_details_link_to_sets_and_open_product_photo_gallery(): void
    {
        [$staff, $parent, $component] = $this->makeProducts();
        $this->makeSet($parent, $component, 2, 400);
        $parent->update(['image' => 'chair-cover.jpg']);

        $this->actingAs($staff)
            ->get(route('staff.products.show', $parent))
            ->assertOk()
            ->assertSee('View Bundles / Sets')
            ->assertSee('#product-gallery-modal')
            ->assertSee('product-gallery-carousel');
    }

    public function test_staff_product_list_filters_for_location_and_set_availability(): void
    {
        [$staff, $parent, $component] = $this->makeProducts();
        $parent->update(['location' => 'Showroom Floor - Furniture Section']);
        $this->makeSet($parent, $component, 2, 400);

        $this->actingAs($staff)
            ->get(route('staff.products.index', [
                'location' => 'Showroom Floor - Furniture Section',
                'selling_option' => 'set_available',
            ]))
            ->assertOk()
            ->assertSee($parent->name)
            ->assertSee('Set Available')
            ->assertDontSee($component->name);
    }

    public function test_checkout_uses_bundle_price_and_deducts_items_per_bundle_from_branch_stock(): void
    {
        [$staff, $parent, $component, , $parentInventory, $componentInventory] = $this->makeProducts();
        $set = $this->makeSet($parent, $component, 2, 400);

        $this->actingAs($staff)
            ->post(route('staff.sales.store'), [
                'cart_data' => json_encode([[
                    'id' => $parent->id,
                    'quantity' => 2,
                    'product_set_id' => $set->id,
                ]]),
                'money_received' => 800,
            ])
            ->assertRedirect(route('staff.sales.pos', ['clear_cart' => 'true']));

        $saleItem = SaleItem::sole();
        $this->assertSame($set->name, $saleItem->set_name);
        $this->assertSame((int) $set->id, (int) $saleItem->product_set_id);
        $this->assertSame(400.0, (float) $saleItem->price);
        $this->assertSame(800.0, (float) $saleItem->total);
        $this->assertSame(800.0, (float) Sale::sole()->total_amount);
        $this->assertSame(1, $parentInventory->fresh()->current_stock);
        $this->assertSame(5, $componentInventory->fresh()->current_stock);
    }

    public function test_checkout_rejects_a_bundle_when_branch_stock_is_below_items_per_bundle(): void
    {
        [$staff, $parent, $component, , $parentInventory] = $this->makeProducts(parentStock: 3);
        $set = $this->makeSet($parent, $component, 4, 400);

        $this->actingAs($staff)
            ->from('/staff/pos')
            ->post(route('staff.sales.store'), [
                'cart_data' => json_encode([[
                    'id' => $parent->id,
                    'quantity' => 2,
                    'product_set_id' => $set->id,
                ]]),
                'money_received' => 800,
            ])
            ->assertRedirect('/staff/pos')
            ->assertSessionHasErrors('cart_data');

        $this->assertSame(3, $parentInventory->fresh()->current_stock);
        $this->assertSame(0, Sale::count());
    }

    public function test_single_item_checkout_still_deducts_only_one_unit(): void
    {
        [$staff, $parent, , , $parentInventory] = $this->makeProducts();

        $this->actingAs($staff)
            ->post(route('staff.sales.store'), [
                'cart_data' => json_encode([[
                    'id' => $parent->id,
                    'quantity' => 1,
                ]]),
                'money_received' => 250,
            ])
            ->assertRedirect(route('staff.sales.pos', ['clear_cart' => 'true']));

        $this->assertSame(4, $parentInventory->fresh()->current_stock);
    }

    public function test_products_in_any_category_can_have_a_set_management_page(): void
    {
        [$staff, $parent] = $this->makeProducts(categoryName: 'Furniture');

        $this->actingAs($staff)
            ->get(route('staff.product-sets.index', $parent))
            ->assertOk()
            ->assertSee('Add set option');
    }

    private function makeProducts(
        string $categoryName = 'Chair',
        int $parentStock = 5,
        int $componentStock = 5
    ): array {
        $branch = Branch::forceCreate(['branch_name' => 'Main Branch']);
        $staff = User::factory()->create([
            'branch_id' => $branch->id,
            'role' => 'staff',
        ]);
        $category = Category::forceCreate(['name' => $categoryName]);
        $componentCategory = Category::forceCreate(['name' => 'Ceramics']);
        $parent = Product::forceCreate([
            'name' => 'Wood Chair',
            'sku' => 'CHAIR-' . uniqid(),
            'category_id' => $category->id,
            'price' => 250,
        ]);
        $component = Product::forceCreate([
            'name' => 'Ceramic Plate',
            'sku' => 'PLATE-' . uniqid(),
            'category_id' => $componentCategory->id,
            'price' => 100,
        ]);
        $parentInventory = Inventory::create([
            'branch_id' => $branch->id,
            'product_id' => $parent->id,
            'current_stock' => $parentStock,
        ]);
        $componentInventory = Inventory::create([
            'branch_id' => $branch->id,
            'product_id' => $component->id,
            'current_stock' => $componentStock,
        ]);

        return [$staff, $parent, $component, $branch, $parentInventory, $componentInventory];
    }

    private function makeSet(Product $parent, Product $component, int $componentQuantity, float $price): ProductSet
    {
        $set = $parent->sets()->create([
            'name' => 'Chair and plate set',
            'set_price' => $price,
        ]);
        ProductSetItem::create([
            'product_set_id' => $set->id,
            'product_id' => $parent->id,
            'quantity' => $componentQuantity,
        ]);

        return $set;
    }
}
