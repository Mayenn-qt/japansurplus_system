<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $branches = Branch::query()->whereIn('branch_name', [
            'Sorsogon Branch',
            'Juban Branch',
            'Masbate Branch',
        ])->get()->keyBy('branch_name');

        User::updateOrCreate(
            ['email' => 'owner@ohaiyojapan.com'],
            [
                'name' => 'Store Owner',
                'password' => Hash::make('owner_ohaiyojapan'),
                'role' => 'owner',
                'branch_id' => null,
            ]
        );

        foreach ([
            [
                'name' => 'Sorsogon Staff',
                'email' => 'staffmain@ohaiyojapan.com',
                'branch' => 'Sorsogon Branch',
                'password' => 'main_ohaiyojapan',
            ],
            [
                'name' => 'Juban Staff',
                'email' => 'staffjuban@ohaiyojapan.com',
                'branch' => 'Juban Branch',
                'password' => 'juban_ohaiyojapan',
            ],
            [
                'name' => 'Masbate Staff',
                'email' => 'staffmasbate@ohaiyojapan.com',
                'branch' => 'Masbate Branch',
                'password' => 'masbate_ohaiyojapan',
            ],
        ] as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => Hash::make($account['password']),
                    'role' => 'staff',
                    'branch_id' => $branches->get($account['branch'])->id,
                ]
            );
        }
    }
}
