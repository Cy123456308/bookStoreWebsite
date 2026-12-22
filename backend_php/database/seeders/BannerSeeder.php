<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BannerSeeder extends Seeder
{
    public function run(): void
    {
        $exists = DB::table('banners')->first();
        if (!$exists) {
            DB::table('banners')->insert([
                'id' => 'banner-1',
                'image' => '/hirogawa-logo.jpg',
                'title' => '宏河書房へようこそ',
                'link' => '/books',
                'order' => 0,
                'sortWeight' => 100,
            ]);
        }
    }
}
