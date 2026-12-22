<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';
    protected $table = 'banners';

    protected $fillable = [
        'id', 'image', 'title', 'link', 'order', 'sortWeight',
    ];

    protected $casts = [
        'order' => 'integer',
        'sortWeight' => 'integer',
    ];

    public $timestamps = false;
}
