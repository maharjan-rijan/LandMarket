<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

return new class extends Migration {
    protected $connection = 'mongodb';

    public function up(): void
    {
        Schema::connection('mongodb')->table('listings', function (Blueprint $c) {
            $c->geospatial('location', '2dsphere');
            $c->index('plot_key');
        });
        Schema::connection('mongodb')->table('ownership_records', function (Blueprint $c) {
            $c->unique(['listing_id', 'seq']); // stops two transfers forking the chain
        });
        Schema::connection('mongodb')->table('land_documents', function (Blueprint $c) {
            $c->index('sha256');
        });
    }
};
