<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class userSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $accounts = [
            [
                'email' => 'admin@promanage.test',
                'name' => 'Admin',
                'role' => 'admin',
            ],
            [
                'email' => 'manager@promanage.test',
                'name' => 'Manager',
                'role' => 'manager',
            ],
            [
                'email' => 'tim@promanage.test',
                'name' => 'Team Member',
                'role' => 'tim',
            ],
        ];

        foreach ($accounts as $account) {
            $user = User::firstOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => Hash::make('password123'),
                    'is_active' => true,
                ]
            );

            if ($user->email_verified_at === null) {
                $user->email_verified_at = now();
                $user->save();
            }

            $user->syncRoles([$account['role']]);
        }
    }
}
