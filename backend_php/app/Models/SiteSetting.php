<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    protected $table = 'site_settings';
    public $timestamps = false;

    protected $fillable = [
        'id', 'name', 'intro', 'twitterUrl', 'twitterText',
        'email', 'address', 'phone', 'company', 'services',
        'clients', 'homeSections', 'logoUrl',
        'businessLead', 'businessIntro', 'businessNote',
    ];

    protected $casts = [
        'company' => 'array',
        'services' => 'array',
        'clients' => 'array',
        'homeSections' => 'array',
    ];
}
