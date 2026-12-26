<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Listing extends Model
{
    protected $connection = 'mongodb';
    protected $fillable = [
        'title',
        'price',
        'area_sqm',
        'district',
        'municipality',
        'ward',
        'kitta_no',
        'location',
        'province',
        'tole',
        'roadFt',
        'facing',
        'documents',
        'description'
    ];
}
