<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

use App\Models\{SavedSearch, SearchAlert};
use App\Services\PriceEstimator;
use Illuminate\Http\Request;

class FeatureController extends Controller
{
    public function estimate(Request $request, PriceEstimator $estimator)
    {
        return $estimator->estimate($request->validate([
            'district' => 'required|string',
            'municipality' => 'required|string',
            'ward' => 'nullable|integer',
            'area_sqm' => 'required|numeric|min:1',
            'road_ft' => 'nullable|numeric|min:1',
        ]));
    }

    private function uid(Request $r): string
    {
        return (string)$r->user()->id;
    }

    public function index(Request $r)
    {
        return [
            'searches' => SavedSearch::where('user_id', $this->uid($r))->get(),
            'alerts' => SearchAlert::where('user_id', $this->uid($r))->latest()->limit(50)->get()
        ];
    }

    public function store(Request $r)
    {
        $v = $r->validate([
            'district' => 'required|string',
            'municipality' => 'nullable|string',
            'max_price' => 'nullable|numeric|min:1',
            'min_area_sqm' => 'nullable|numeric|min:1',
        ]);
        abort_if(SavedSearch::where('user_id', $this->uid($r))->count() >= 10, 422, 'Limit of 10 saved searches');
        return response()->json(SavedSearch::create($v + ['user_id' => $this->uid($r)]), 201);
    }

    public function destroy(Request $r, string $id)
    {
        SavedSearch::where('user_id', $this->uid($r))->findOrFail($id)->delete();
        SearchAlert::where('user_id', $this->uid($r))->where('saved_search_id', $id)->delete();
        return response()->noContent();
    }

    public function read(Request $r, string $id)
    {
        SearchAlert::where('user_id', $this->uid($r))->findOrFail($id)->update(['read' => true]);
        return response()->noContent();
    }
}
