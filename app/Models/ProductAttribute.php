<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductAttribute extends Model
{
    protected $fillable = ['type', 'value', 'icon', 'image', 'countries'];

    protected function casts(): array
    {
        return ['countries' => 'array'];
    }
}
