<?php

namespace App\Http\Controllers;

use App\Models\{Land, SavedLand};
use App\Services\LandRecommender;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Process;

class MlController extends Controller
{
    public function similar(string $id, LandRecommender $r)
    {
        return $r->near(collect([Land::findOrFail($id)]));
    }

    public function forMe(Request $request, LandRecommender $r)
    {
        $ids = SavedLand::where('user_id', $request->user()->id)->pluck('land_id');
        return $r->near(Land::whereIn('_id', $ids->all())->get());
    }

    public function price(Request $request)
    {
        $v = $request->validate([
            'district' => 'required|string',
            'municipality' => 'required|string',
            'facing' => 'required|string',
            'area_aana' => 'required|numeric|min:0.1',
            'road_ft' => 'required|numeric|min:1',
        ]);
        $v['area_aana'] = (float)$v['area_aana'];
        $v['road_ft'] = (float)$v['road_ft'];
        $run = Process::timeout(20)->input(json_encode($v))
            ->run([config('services.ml.python'), base_path('ml/predict.py')]);
        if ($run->failed()) {
            report(new \RuntimeException($run->errorOutput()));
            return response()->json(['message' => 'Price model is unavailable.'], 503);
        }
        return response()->json(json_decode($run->output(), true));
    }
}
