<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Discount;
use App\Models\Inventory;
use App\Models\LocationTag;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockTransfer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryPosWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_create_product_with_location_tag_production_date_and_bundle_details(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $branch = Branch::forceCreate(['branch_name' => 'Main Branch']);
        $category = Category::forceCreate(['name' => 'Furniture']);

        $this->actingAs($owner)
            ->post(route('owner.product.store'), [
                'name' => 'Display Cabinet',
                'category_id' => $category->id,
                'supplier_price' => 80,
                'sale_price' => 150,
                'production_date' => '2024-06-15',
                'location' => 'Showroom Floor - Furniture Section',
                'stock' => [$branch->id => 3],
                'set_options_enabled' => '1',
                'set_options' => [[
                    'name' => 'Cabinet and lamp bundle',
                    'description' => 'Cabinet with matching lamp',
                    'set_price' => 220,
                    'items_per_bundle' => 2,
                ]],
            ])
            ->assertRedirect(route('owner.product'));

        $product = Product::where('name', 'Display Cabinet')->with('locationTag')->sole();
        $this->assertSame('2024-06-15', $product->production_date->format('Y-m-d'));
        $this->assertSame('Showroom Floor - Furniture Section', $product->locationTag->name);
        $this->assertSame('Cabinet with matching lamp', $product->sets()->sole()->description);
        $this->assertSame(3, (int) $product->inventories()->sole()->current_stock);

        $this->actingAs($owner)
            ->get(route('owner.product'))
            ->assertOk()
            ->assertViewHas('locationTags', fn ($tags) => $tags->contains('Showroom Floor - Furniture Section')
                && ! $tags->contains('Display Cabinet'));
    }

    public function test_pos_can_filter_products_by_normalized_location_tag(): void
    {
        [$staff, $product, $branch] = $this->makeStockedProduct();
        $tag = LocationTag::create(['name' => 'Warehouse - Rack 2']);
        $product->update(['location' => $tag->name, 'location_tag_id' => $tag->id]);

        $this->actingAs($staff)
            ->get(route('staff.pos', ['location_tag' => $tag->name]))
            ->assertOk()
            ->assertSee($tag->name)
            ->assertSee('Single ₱100.00');
    }

    public function test_discount_rule_conditions_are_checked_before_checkout(): void
    {
        [$staff, $product] = $this->makeStockedProduct();
        $product->update(['condition' => 'Good']);
        $rule = Discount::create([
            'name' => 'Good condition promotion',
            'min_purchase' => 100,
            'discount_type' => 'percentage',
            'discount_value' => 10,
            'category_id' => $product->category_id,
            'applicable_condition' => 'Good',
            'is_active' => true,
        ]);

        $this->actingAs($staff)
            ->post(route('staff.sales.store'), [
                'cart_data' => json_encode([['id' => $product->id, 'quantity' => 1]]),
                'discount_id' => $rule->id,
                'money_received' => 90,
            ])
            ->assertRedirect(route('staff.sales.pos', ['clear_cart' => 'true']));

        $sale = Sale::sole();
        $this->assertSame((int) $rule->id, (int) $sale->discount_id);
        $this->assertSame(10.0, (float) $sale->discount);
        $this->assertSame(90.0, (float) $sale->total_amount);
    }

    public function test_discount_rule_rejects_a_nonmatching_item_condition(): void
    {
        [$staff, $product] = $this->makeStockedProduct();
        $product->update(['condition' => 'Fair']);
        $rule = Discount::create([
            'name' => 'Good condition promotion',
            'min_purchase' => 100,
            'discount_type' => 'fixed',
            'discount_value' => 15,
            'applicable_condition' => 'Good',
            'is_active' => true,
        ]);

        $this->actingAs($staff)
            ->from('/staff/pos')
            ->post(route('staff.sales.store'), [
                'cart_data' => json_encode([['id' => $product->id, 'quantity' => 1]]),
                'discount_id' => $rule->id,
                'money_received' => 100,
            ])
            ->assertRedirect('/staff/pos')
            ->assertSessionHasErrors('discount_id');

        $this->assertSame(0, Sale::count());
        $this->assertSame(5, (int) $product->inventories()->sole()->current_stock);
    }

    public function test_default_seeder_keeps_products_sales_discounts_and_transfers_empty(): void
    {
        $this->seed();

        $this->assertSame(0, Product::count());
        $this->assertSame(0, Sale::count());
        $this->assertSame(0, Discount::count());
        $this->assertSame(0, StockTransfer::count());
    }

    public function test_manual_discount_over_limit_requires_owner_credentials(): void
    {
        [$staff, $product] = $this->makeStockedProduct();
        $owner = User::factory()->create(['role' => 'owner']);
        $payload = [
            'cart_data' => json_encode([['id' => $product->id, 'quantity' => 1]]),
            'discount' => 20,
            'money_received' => 80,
        ];

        $this->actingAs($staff)
            ->from('/staff/pos')
            ->post(route('staff.sales.store'), $payload)
            ->assertRedirect('/staff/pos')
            ->assertSessionHasErrors('authorization_email');
        $this->assertSame(0, Sale::count());

        $this->actingAs($staff)
            ->post(route('staff.sales.store'), $payload + [
                'authorization_email' => $owner->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('staff.sales.pos', ['clear_cart' => 'true']));

        $this->assertSame((int) $owner->id, (int) Sale::sole()->discount_authorized_by);
        $this->assertSame(80.0, (float) Sale::sole()->total_amount);
    }

    public function test_transfer_approval_moves_stock_between_branches(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        [, $product, $sourceBranch] = $this->makeStockedProduct();
        $targetBranch = Branch::forceCreate(['branch_name' => 'Juban Branch']);

        $this->actingAs($owner)
            ->post(route('owner.stock-transfers.store'), [
                'product_id' => $product->id,
                'source_branch_id' => $sourceBranch->id,
                'target_branch_id' => $targetBranch->id,
                'quantity' => 2,
            ])
            ->assertRedirect(route('owner.stock-transfers.index'));

        $transfer = StockTransfer::sole();
        $this->post(route('owner.stock-transfers.approve', $transfer))
            ->assertRedirect(route('owner.stock-transfers.index'));

        $this->assertSame(3, (int) $product->inventories()->where('branch_id', $sourceBranch->id)->sole()->current_stock);
        $this->assertSame(2, (int) $product->inventories()->where('branch_id', $targetBranch->id)->sole()->current_stock);
        $this->assertSame('approved', $transfer->fresh()->status);
    }

    public function test_transfer_approval_rechecks_source_stock_and_never_goes_negative(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        [, $product, $sourceBranch] = $this->makeStockedProduct();
        $targetBranch = Branch::forceCreate(['branch_name' => 'Masbate Branch']);
        $transfer = StockTransfer::create([
            'product_id' => $product->id,
            'source_branch_id' => $sourceBranch->id,
            'target_branch_id' => $targetBranch->id,
            'quantity' => 2,
            'requested_by' => $owner->id,
        ]);
        $product->inventories()->where('branch_id', $sourceBranch->id)->update(['current_stock' => 1]);

        $this->actingAs($owner)
            ->from(route('owner.stock-transfers.index'))
            ->post(route('owner.stock-transfers.approve', $transfer))
            ->assertRedirect(route('owner.stock-transfers.index'))
            ->assertSessionHasErrors('transfer');

        $this->assertSame(1, (int) $product->inventories()->where('branch_id', $sourceBranch->id)->sole()->current_stock);
        $this->assertDatabaseMissing('inventories', [
            'product_id' => $product->id,
            'branch_id' => $targetBranch->id,
        ]);
        $this->assertSame('pending', $transfer->fresh()->status);
    }

    private function makeStockedProduct(): array
    {
        $branch = Branch::forceCreate(['branch_name' => 'Main Branch']);
        $staff = User::factory()->create([
            'branch_id' => $branch->id,
            'role' => 'staff',
        ]);
        $category = Category::forceCreate(['name' => 'Furniture']);
        $product = Product::forceCreate([
            'name' => 'Wooden Stool',
            'sku' => 'STOOL-' . uniqid(),
            'category_id' => $category->id,
            'price' => 100,
            'sale_price' => 100,
        ]);
        Inventory::create([
            'branch_id' => $branch->id,
            'product_id' => $product->id,
            'current_stock' => 5,
        ]);

        return [$staff, $product, $branch];
    }
}
