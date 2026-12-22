<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['id' => 'tech', 'name' => 'テクノロジー'],
            ['id' => 'business', 'name' => 'ビジネス'],
            ['id' => 'literature', 'name' => '文学'],
            ['id' => 'science', 'name' => 'サイエンス'],
            ['id' => 'history', 'name' => '歴史'],
        ];

        foreach ($categories as $c) {
            $exists = DB::table('categories')->where('id', $c['id'])->exists();
            if (!$exists) {
                DB::table('categories')->insert($c);
            }
        }
    }
}
