<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Download extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';
    protected $table = 'downloads';

    protected $fillable = [
        'id', 'name', 'url', 'size', 'description', 'publishedAt',
    ];

    public $timestamps = false;
}
