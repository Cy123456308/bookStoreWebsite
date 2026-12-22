<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NavItem extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';
    protected $table = 'nav_items';

    protected $fillable = [
        'id', 'label', 'to', 'order', 'visible',
    ];

    protected $casts = [
        'order' => 'integer',
        'visible' => 'boolean',
    ];

    public $timestamps = false;
}
