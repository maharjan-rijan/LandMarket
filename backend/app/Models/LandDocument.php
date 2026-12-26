<?php

namespace App\Models;

use     MongoDB\Laravel\Eloquent\Model;

class LandDocument extends Model
{
    protected $connection = 'mongodb';

    protected $guarded = [];
    protected $hidden = ['path'];
}
