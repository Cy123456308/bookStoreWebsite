<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NavItemSeeder extends Seeder
{
    public function run(): void
    {
        // The rights migration already creates /rights on an empty database.
        $items = [
            ['nav-home', 'ホーム', '/sy'],
            ['nav-business', '業務内容', '/shjs'],
            ['nav-books', '刊行書籍', '/books'],
            ['nav-rights', '著作権事業', '/rights'],
            ['nav-articles', 'お知らせ', '/shhy'],
            ['nav-company', '会社概要', '/zpxx'],
            ['nav-contact', 'お問い合わせ', '/contact'],
        ];

        if (DB::table('nav_items')->where('id', '!=', 'nav-rights')->exists()) {
            return;
        }

        foreach ($items as $order => [$id, $label, $to]) {
            DB::table('nav_items')->updateOrInsert(
                ['id' => $id],
                compact('label', 'to', 'order') + ['visible' => true]
            );
        }
    }
}
