<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Priority extends Model
{
    protected $table = 'priority';
    protected $primaryKey = 'priority_id';
    protected $fillable = [
        'priority_name',
    ];
}
