<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SiteSettingSeeder extends Seeder
{
    public function run(): void
    {
        $exists = DB::table('site_settings')->first();
        if (!$exists) {
            DB::table('site_settings')->insert([
                'name' => '宏河書房',
                'intro' => '宏河書房は、テクノロジーとビジネスに関する専門書籍を扱う書店です。',
                'twitterUrl' => 'https://twitter.com/hirogawa',
                'twitterText' => '宏河書房の最新情報をお届けします',
                'email' => 'info@hirogawa.jp',
                'address' => '東京都千代田区',
                'phone' => '03-1234-5678',
                'company' => json_encode(['name' => '宏河書房株式会社', 'established' => '2020']),
                'services' => json_encode(['書籍販売', 'オンラインストア', '企業向けソリューション']),
                'clients' => json_encode(['テック企業', 'スタートアップ', '教育機関']),
                'homeSections' => json_encode([
                    ['id' => 'sec_new', 'title' => '新刊紹介', 'bookId' => 'book-sample-1'],
                ]),
                'logoUrl' => null,
                'businessLead' => 'テクノロジーとビジネスの架け橋',
                'businessIntro' => '宏河書房は、最新のテクノロジーとビジネスの知識を提供する書店です。',
                'businessNote' => 'お客様に最適な書籍をご提案いたします。',
            ]);
        }
    }
}
