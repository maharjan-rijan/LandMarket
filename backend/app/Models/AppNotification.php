<?php
namespace App\Models;
use MongoDB\Laravel\Eloquent\Model;

class AppNotification extends Model
{
    protected $connection = 'mongodb';
    protected $guarded = [];
    protected $casts = ['read' => 'boolean'];
}
