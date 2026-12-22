<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Article extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';
    protected $table = 'articles';

    protected $fillable = [
        'id', 'title', 'excerpt', 'cover', 'body',
        'category', 'publishedAt', 'sortWeight', 'featured',
    ];

    protected $casts = [
        'featured' => 'boolean',
        'sortWeight' => 'integer',
    ];

    public $timestamps = false;
}
