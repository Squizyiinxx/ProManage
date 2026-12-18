<?php

namespace Database\Seeders;

use App\Models\Client;
use Illuminate\Database\Seeder;

class clients extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $clients = [
            [
                'email' => 'ms21@gmail.com',
                'name' => 'Agus',
                'phone' => '+62 812-3456-7890',
                'company' => 'PT Mitra Sejahtera',
                'address' => 'Jl. Raya Pemrograman No. 123, Jakarta',
                'is_active' => true,
            ],
            [
                'email' => 'contact@nusantaratech.co.id',
                'name' => 'Rina Kusuma',
                'phone' => '+62 811-9876-5432',
                'company' => 'PT Nusantara Teknologi',
                'address' => 'Jl. Jenderal Sudirman Kav. 45, Jakarta',
                'is_active' => true,
            ],
        ];

        foreach ($clients as $client) {
            Client::firstOrCreate(
                ['email' => $client['email']],
                $client
            );
        }
    }
}
