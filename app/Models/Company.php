<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    use HasFactory;

    protected $fillable = [
        'regcode',
        'name',
        'type',
        'registered',
        'terminated',
        'closed',
        'address',
        'region',
        'city',
            'index',
    ];

    protected $casts = [
        'registered' => 'date',
        'terminated' => 'date',
        'closed' => 'boolean',
    ];

    // category relationship removed
}
