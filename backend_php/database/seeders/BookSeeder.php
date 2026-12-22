<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        $books = [
            [
                'id' => 'book-sample-1',
                'title' => 'プログラミングの基礎',
                'author' => '山田太郎',
                'cover' => null,
                'price' => 2800,
                'isbn' => '978-4-0000-0001-1',
                'publishDate' => '2024-01-15',
                'category' => 'tech',
                'description' => 'プログラミングの基礎を学ぶ入門書です。',
                'onSale' => true,
                'amazonUrl' => null,
                'relatedIds' => json_encode([]),
                'sampleImages' => json_encode([]),
                'sortWeight' => 100,
                'featured' => true,
            ],
            [
                'id' => 'book-sample-2',
                'title' => 'ビジネス戦略入門',
                'author' => '佐藤花子',
                'cover' => null,
                'price' => 3200,
                'isbn' => '978-4-0000-0002-8',
                'publishDate' => '2024-03-20',
                'category' => 'business',
                'description' => '現代のビジネス戦略について解説します。',
                'onSale' => true,
                'amazonUrl' => null,
                'relatedIds' => json_encode([]),
                'sampleImages' => json_encode([]),
                'sortWeight' => 90,
                'featured' => false,
            ],
        ];

        foreach ($books as $book) {
            $exists = DB::table('books')->where('id', $book['id'])->exists();
            if (!$exists) {
                DB::table('books')->insert($book);
            }
        }
    }
}
