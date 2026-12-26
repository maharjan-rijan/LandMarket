<?php
namespace App\Models;
use MongoDB\Laravel\Eloquent\Model;

class SavedSearch extends Model
{
    protected $connection = 'mongodb';
    protected $guarded = [];
}
