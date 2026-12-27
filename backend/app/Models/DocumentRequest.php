<?php
namespace App\Models;
use MongoDB\Laravel\Eloquent\Model;

class DocumentRequest extends Model
{
    protected $connection = 'mongodb';
    protected $guarded = [];
}
