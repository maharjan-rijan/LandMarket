<?php
namespace App\Services;
use App\Models\{Listing, SavedSearch, SearchAlert};

class AlertMatcher
{
    public function run(Listing $l): void
    {
        foreach (SavedSearch::where('district', $l->district)->cursor() as $s) {
            if ($s->user_id === (string)$l->owner_id) continue;
            if ($s->municipality && $s->municipality !== $l->municipality) continue;
            if ($s->max_price && $l->price > $s->max_price) continue;
            if ($s->min_area_sqm && $l->area_sqm < $s->min_area_sqm) continue;
            SearchAlert::firstOrCreate(
                ['saved_search_id' => (string)$s->id, 'listing_id' => (string)$l->id],
                ['user_id' => $s->user_id, 'title' => $l->title, 'price' => $l->price, 'read' => false]
            );
        }
    }
}
