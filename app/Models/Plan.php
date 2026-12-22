<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['enabled' => 'boolean', 'price_minor' => 'integer', 'visit_limit' => 'integer'];
}
