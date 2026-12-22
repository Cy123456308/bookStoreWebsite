<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Book extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';
    protected $table = 'books';

    protected $fillable = [
        'id', 'title', 'author', 'cover', 'price',
        'isbn', 'publishDate', 'category', 'description',
        'onSale', 'amazonUrl', 'relatedIds', 'sampleImages',
        'sortWeight', 'featured',
    ];

    protected $casts = [
        'onSale' => 'boolean',
        'featured' => 'boolean',
        'sortWeight' => 'integer',
        'relatedIds' => 'array',
        'sampleImages' => 'array',
    ];

    public $timestamps = false;

    public function category()
    {
        return $this->belongsTo(Category::class, 'category');
    }
}
