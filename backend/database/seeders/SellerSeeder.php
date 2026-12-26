<?php

namespace Database\Seeders;

use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Demo sellers and their stores. Password for every account: password */
class SellerSeeder extends Seeder
{
    // key => [person, store name, type, district, verified, since, phone, about]
    public const ACCOUNTS = [
        'himal'    => ['Dipak Himal', 'Himal Land Traders', 'Agency', 'Kathmandu', true, 2014, '+977 9800000011', 'Residential and plotting land across the valley. Every listing has its lalpurja and trace map checked before it goes live.'],
        'patan'    => ['Sabina Tamrakar', 'Patan Plot House', 'Agency', 'Lalitpur', true, 2018, '+977 9800000012', 'Small and mid-size plots in Lalitpur, with a focus on 13 to 20 ft road access.'],
        'gandaki'  => ['Roshan Gurung', 'Gandaki Realty', 'Agency', 'Kaski', true, 2016, '+977 9800000013', 'Hill-view and lakeside-side land around Pokhara for homes and homestays.'],
        'sunita'   => ['Sunita Shrestha', 'Sunita Shrestha', 'Owner', 'Bhaktapur', false, 2025, '+977 9800000014', 'Selling family land in Bhaktapur directly, no agent fees.'],
        'narayani' => ['Bikash Poudel', 'Narayani Land Co.', 'Agency', 'Chitwan', true, 2012, '+977 9800000015', 'Large plots and commercial land around Bharatpur and Ratnanagar.'],
    ];

    public function run(): void
    {
        if (app()->environment('production')) {
            return;
        }

        foreach (self::ACCOUNTS as $key => [$person, $storeName, $type, $district, $verified, $since, $phone, $about]) {
            $email = "{$key}@landmarket.test";

            $user = User::updateOrCreate(['email' => $email], [
                'name'     => $person,
                'password' => 'password',
                'role'     => 'seller',
                'phone'    => $phone,
                'seeded'   => true,
            ]);

            Store::updateOrCreate(['owner_id' => $user->id], [
                'name'     => $storeName,
                'type'     => $type,
                'district' => $district,
                'phone'    => $phone,
                'email'    => $email,
                'about'    => $about,
                'verified' => $verified,
                'since'    => $since,
                'seeded'   => true,
            ]);
        }
    }
}
