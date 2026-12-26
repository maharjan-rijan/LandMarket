<?php
namespace App\Models;
use MongoDB\Laravel\Eloquent\Model;

class SearchAlert extends Model
{
    protected $connection = 'mongodb';
    protected $guarded = [];
}
