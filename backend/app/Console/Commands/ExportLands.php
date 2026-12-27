<?php

namespace App\Console\Commands;

use App\Models\Land;
use Illuminate\Console\Command;

class ExportLands extends Command
{
    protected $signature = 'ml:export';
    protected $description = 'Export land data for price model training';

    public function handle(): void
    {
        $cols = ['district', 'municipality', 'facing', 'area_aana', 'road_ft', 'price_per_aana'];
        $file = fopen(base_path('ml/lands.csv'), 'w');
        fputcsv($file, $cols);
        $n = 0;
        foreach (Land::whereIn('status', ['active', 'sold'])->get() as $l) {
            fputcsv($file, array_map(fn($c) => $l->$c, $cols));
            $n++;
        }
        fclose($file);
        $this->info("$n lands exported to ml/lands.csv");
    }
}
