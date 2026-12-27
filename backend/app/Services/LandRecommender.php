<?php

namespace App\Services;

use App\Models\Land;
use Illuminate\Support\Collection;

/** Content-based filtering: K nearest neighbours with a weighted mixed-type distance */
class LandRecommender
{
    private function distance(Land $a, Land $b): float
    {
        $ratio = fn($x, $y) => min(1, abs(log(max($x, 0.01) / max($y, 0.01))) / log(4)); // 4x apart = 1
        return 0.30 * ($a->district === $b->district ? 0 : 1)
            + 0.10 * ($a->municipality === $b->municipality ? 0 : 1)
            + 0.30 * $ratio($a->price_per_aana, $b->price_per_aana)
            + 0.15 * $ratio($a->area_aana, $b->area_aana)
            + 0.10 * min(1, abs($a->road_ft - $b->road_ft) / 20)
            + 0.05 * ($a->facing === $b->facing ? 0 : 1);
    }

    /** $seeds: lands the buyer likes. Each candidate is scored against its closest seed. */
    public function near(Collection $seeds, int $k = 5): Collection
    {
        if ($seeds->isEmpty()) return collect();
        $skip = $seeds->map(fn($l) => (string)$l->id)->flip();

        return Land::where('status', 'active')->get() // fine for a few thousand lands
            ->reject(fn($l) => $skip->has((string)$l->id))
            ->map(function ($l) use ($seeds) {
                $l->match = (int) round(100 * (1 - $seeds->min(fn($s) => $this->distance($s, $l))));
                return $l;
            })
            ->sortByDesc('match')->take($k)->values();
    }
}
