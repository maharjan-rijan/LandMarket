<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

return new class extends Migration {
    protected $connection = 'mongodb';

    public function up(): void
    {
        Schema::connection('mongodb')->table('search_alerts', function (Blueprint $c) {
            $c->unique(['saved_search_id', 'listing_id']); // no duplicate alerts
            $c->index('user_id');
        });
    }
};
