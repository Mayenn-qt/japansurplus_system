<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_sees_database_users_with_their_roles_and_branches(): void
    {
        $this->seed([BranchSeeder::class, UserSeeder::class]);
        $owner = User::query()->where('role', 'owner')->sole();

        $this->actingAs($owner)
            ->get(route('owner.user'))
            ->assertOk()
            ->assertSeeText('Admin / Owner')
            ->assertSeeText('Branch Staff')
            ->assertSeeText('Sorsogon Branch')
            ->assertSeeText('Juban Branch')
            ->assertSeeText('Masbate Branch');

        $this->assertDatabaseCount('users', 4);
        $this->assertSame(3, User::query()->where('role', 'staff')->count());
    }

    public function test_owner_can_update_a_user_and_hash_a_new_password(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $originalBranch = $this->makeBranch('Sorsogon Branch');
        $newBranch = $this->makeBranch('Masbate Branch');
        $staff = User::factory()->create([
            'role' => 'staff',
            'branch_id' => $originalBranch->id,
            'password' => Hash::make('original-password'),
        ]);

        $this->actingAs($owner)
            ->put(route('owner.users.update', $staff), [
                'name' => 'Updated Staff',
                'email' => 'updated@example.com',
                'branch_id' => $newBranch->id,
                'password' => 'new-secure-password',
            ])
            ->assertRedirect(route('owner.user'));

        $staff->refresh();
        $this->assertSame('Updated Staff', $staff->name);
        $this->assertSame('updated@example.com', $staff->email);
        $this->assertSame($newBranch->id, $staff->branch_id);
        $this->assertTrue(Hash::check('new-secure-password', $staff->password));
    }

    public function test_blank_password_retains_existing_password(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $branch = $this->makeBranch('Sorsogon Branch');
        $staff = User::factory()->create([
            'role' => 'staff',
            'branch_id' => $branch->id,
            'password' => Hash::make('original-password'),
        ]);
        $existingHash = $staff->password;

        $this->actingAs($owner)
            ->put(route('owner.users.update', $staff), [
                'name' => $staff->name,
                'email' => $staff->email,
                'branch_id' => $branch->id,
                'password' => '',
            ])
            ->assertRedirect(route('owner.user'));

        $this->assertSame($existingHash, $staff->fresh()->password);
    }

    public function test_staff_login_and_sales_use_the_assigned_branch(): void
    {
        $branch = $this->makeBranch('Juban Branch');
        $otherBranch = $this->makeBranch('Masbate Branch');
        $staff = User::factory()->create([
            'role' => 'staff',
            'branch_id' => $branch->id,
            'email' => 'juban@example.com',
            'password' => Hash::make('staff-password'),
        ]);
        $product = Product::create([
            'name' => 'Test Product',
            'sku' => 'TEST-001',
            'category_id' => '1',
            'price' => 100,
        ]);
        $branchInventory = Inventory::create([
            'branch_id' => $branch->id,
            'product_id' => $product->id,
            'current_stock' => 5,
        ]);
        $otherInventory = Inventory::create([
            'branch_id' => $otherBranch->id,
            'product_id' => $product->id,
            'current_stock' => 8,
        ]);

        $this->post(route('login.submit'), [
            'email' => $staff->email,
            'password' => 'staff-password',
        ])
            ->assertRedirect(route('staff.sales.pos'))
            ->assertSessionHas('branch_id', $branch->id);

        $this->post(route('staff.sales.store'), [
            'cart_data' => json_encode([['id' => $product->id, 'quantity' => 1]]),
            'money_received' => 100,
            'branch_id' => $otherBranch->id,
        ])->assertRedirect(route('staff.sales.pos', ['clear_cart' => 'true']));

        $sale = Sale::query()->sole();
        $this->assertSame($staff->id, $sale->user_id);
        $this->assertSame($branch->id, $sale->branch_id);
        $this->assertSame(4, $branchInventory->fresh()->current_stock);
        $this->assertSame(8, $otherInventory->fresh()->current_stock);
    }

    public function test_staff_without_a_branch_cannot_log_in(): void
    {
        $staff = User::factory()->create([
            'role' => 'staff',
            'email' => 'unassigned@example.com',
            'password' => Hash::make('staff-password'),
        ]);

        $this->post(route('login.submit'), [
            'email' => $staff->email,
            'password' => 'staff-password',
        ])
            ->assertRedirect()
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    private function makeBranch(string $name): Branch
    {
        return Branch::forceCreate(['branch_name' => $name]);
    }
}
