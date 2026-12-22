<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';
    protected $table = 'categories';
    protected $fillable = ['id', 'name'];
    public $timestamps = false;

    public function books()
    {
        return $this->hasMany(Book::class, 'category');
    }
}
