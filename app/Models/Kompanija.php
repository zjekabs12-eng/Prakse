<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kompanija extends Model
{
    protected $table = 'kompanijas';

    protected $fillable = [
        'name',
        'registration_number',
        'status',
        'registration_date',
        'employees_count',
    ];
}
