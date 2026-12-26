<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/** Demo buyers. Password for every account: password */
class BuyerSeeder extends Seeder
{
    // key => [name, phone]
    public const ACCOUNTS = [
        'ram'  => ['Ram Karki', '+977 9800000021'],
        'mina' => ['Mina Rai', '+977 9800000022'],
        'anil' => ['Anil Pandey', '+977 9800000023'],
    ];

    public function run(): void
    {
        if (app()->environment('production')) {
            return;
        }

        foreach (self::ACCOUNTS as $key => [$name, $phone]) {
            User::updateOrCreate(['email' => "{$key}@landmarket.test"], [
                'name'     => $name,
                'password' => 'password',
                'role'     => 'buyer',
                'phone'    => $phone,
                'seeded'   => true,
            ]);
        }
    }
}
