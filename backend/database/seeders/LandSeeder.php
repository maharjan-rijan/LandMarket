<?php

namespace Database\Seeders;

use App\Models\Land;
use App\Models\OwnershipTransfer;
use App\Models\Store;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * Bulk SYNTHETIC lands for testing. Prices come from a made-up formula, not the market.
 *
 *   php artisan db:seed --class=LandSeeder
 */
class LandSeeder extends Seeder
{
    private const COUNT = 500;

    // district => [province, base NPR per aana, municipality => price multiplier]
    private const AREAS = [
        'Kathmandu' => ['Bagmati', 3200000, ['Budhanilkantha' => 1.4, 'Tokha' => 1.15, 'Gokarneshwor' => 1.0, 'Nagarjun' => 0.9, 'Kirtipur' => 1.1, 'Tarakeshwar' => 0.8, 'Chandragiri' => 0.85]],
        'Lalitpur'  => ['Bagmati', 2900000, ['Mahalaxmi' => 1.2, 'Godawari' => 0.9]],
        'Bhaktapur' => ['Bagmati', 2200000, ['Madhyapur Thimi' => 1.2, 'Suryabinayak' => 1.1, 'Changunarayan' => 0.8]],
        'Kaski'     => ['Gandaki', 1300000, ['Pokhara Metropolitan City' => 1.0]],
        'Chitwan'   => ['Bagmati', 700000, ['Bharatpur' => 1.1, 'Ratnanagar' => 0.75]],
    ];

    public function run(): void
    {
        if (app()->environment('production')) {
            return;
        }

        $stores = Store::where('seeded', true)->get();
        if ($stores->isEmpty()) {
            $this->command->error('Run "php artisan db:seed" first to create sellers.');

            return;
        }

        mt_srand(42); // same data on every run
        Model::unguard();

        // Remove only what this seeder made before
        OwnershipTransfer::where('synthetic', true)->delete();
        Land::where('synthetic', true)->delete();

        $facings = ['East' => 1.06, 'South' => 1.03, 'North' => 0.98, 'West' => 0.96, 'North-East' => 1.04, 'South-East' => 1.04];
        $pick = fn (array $a) => $a[mt_rand(0, count($a) - 1)];

        for ($i = 1; $i <= self::COUNT; $i++) {
            $district = $pick(array_keys(self::AREAS));
            [$province, $base, $towns] = self::AREAS[$district];
            $town   = $pick(array_keys($towns));
            $facing = $pick(array_keys($facings));
            $road   = $pick([8, 10, 13, 13, 16, 20, 20, 26, 40]);
            $area   = $pick([2.5, 3, 3.5, 4, 4, 5, 5, 6, 8, 10, 12, 16, 32]);
            $status = mt_rand(1, 100) <= 85 ? 'active' : 'sold';

            // wider road = dearer, bigger plot = cheaper per aana, plus +/-12% noise
            $price = $base * $towns[$town] * $facings[$facing]
                * (1 + ($road - 13) * 0.012)
                * pow($area / 5, -0.10)
                * (mt_rand(880, 1120) / 1000);

            $store = $stores->firstWhere('district', $district) ?? $stores->random();

            $land = Land::create([
                'store_id'       => $store->id,
                'owner_id'       => $store->owner_id,
                'title'          => "{$area} aana plot in {$town} #{$i}",
                'province'       => $province,
                'district'       => $district,
                'municipality'   => $town,
                'ward'           => mt_rand(1, 9),
                'area_aana'      => $area,
                'price_per_aana' => (int) round($price, -4),
                'road_ft'        => $road,
                'facing'         => $facing,
                'description'    => "Demo listing: {$area} aana in {$town}, {$district} with {$road} ft road access.",
                'documents'      => ['Lalpurja', 'Trace map'],
                'status'         => $status,
                'featured'       => false,
                'verified'       => true,
                'views'          => mt_rand(0, 300),
                'seeded'         => true,
                'synthetic'      => true,
            ]);

            OwnershipTransfer::create([
                'land_id'    => $land->id,
                'from_owner' => null,
                'to_owner'   => $store->name,
                'date'       => now()->subDays(mt_rand(60, 2000))->toDateString(),
                'note'       => 'Demo ownership record',
                'seeded'     => true,
                'synthetic'  => true,
            ]);
        }

        Model::reguard();
        mt_srand();

        $this->command->info(self::COUNT.' synthetic lands created.');
    }
}
