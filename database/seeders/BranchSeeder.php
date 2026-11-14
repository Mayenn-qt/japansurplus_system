<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        Branch::updateOrCreate(
            ['id' => 1],
            [
                'branch_name' => 'Sorsogon Branch',
                'address' => 'Pangpang',
                'email' => 'sorsogon@ohaiyojapan.com',
            ]
        );

        Branch::updateOrCreate(
            ['id' => 2],
            [
                'branch_name' => 'Juban Branch',
                'address' => 'Juban',
                'email' => 'juban@ohaiyojapan.com',
            ]
        );

        Branch::updateOrCreate(
            ['id' => 3],
            [
                'branch_name' => 'Masbate Branch',
                'address' => 'Masbate',
                'email' => 'masbate@ohaiyojapan.com',
            ]
        );
    }
}
