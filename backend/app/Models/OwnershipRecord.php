<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class OwnershipRecord extends Model
{
    protected $connection = 'mongodb';

    protected $guarded = [];
}
