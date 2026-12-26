<?php
namespace App\Services;
use App\Models\Listing;

class PriceEstimator
{
    public function estimate(array $in): array
    {
        $base = fn() => Listing::whereIn('status', ['approved', 'sold'])->where('district', $in['district']);
        $scope = 'municipality';
        $rows = $base()->where('municipality', $in['municipality'])->get();
        if ($rows->count() < 3) { $scope = 'district'; $rows = $base()->get(); }

        $items = [];
        foreach ($rows as $l) {
            if ($l->area_sqm <= 0 || $l->price <= 0) continue;
            // closer in size, road width and ward = more weight
            $w = 1 / (1 + abs(log($l->area_sqm / $in['area_sqm'])));
            if (!empty($in['road_ft']) && $l->roadFt) $w *= 1 / (1 + abs($l->roadFt - $in['road_ft']) / 10);
            if ($scope === 'municipality' && !empty($in['ward']) && (int)$l->ward === (int)$in['ward']) $w *= 2;
            $items[] = ['rate' => $l->price / $l->area_sqm, 'w' => $w];
        }
        if (count($items) < 3) return ['enough' => false, 'count' => count($items)];

        usort($items, fn($a, $b) => $a['rate'] <=> $b['rate']);
        $total = array_sum(array_column($items, 'w'));
        $at = function (float $q) use ($items, $total) { // weighted percentile
            $sum = 0;
            foreach ($items as $i) { $sum += $i['w']; if ($sum >= $q * $total) return $i['rate']; }
            return end($items)['rate'];
        };
        $price = fn($q) => (int) round($at($q) * $in['area_sqm'], -3);

        return ['enough' => true, 'count' => count($items), 'scope' => $scope,
                'low' => $price(0.25), 'mid' => $price(0.5), 'high' => $price(0.75)];
    }
}
