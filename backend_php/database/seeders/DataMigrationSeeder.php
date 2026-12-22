<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DataMigrationSeeder extends Seeder
{
    public function run(): void
    {
        $pythonDbPath = base_path('../backend_python/site.db');

        if (!file_exists($pythonDbPath)) {
            $this->command->error("Python database not found at: {$pythonDbPath}");
            return;
        }

        $pythonDb = new \SQLite3($pythonDbPath);

        $this->command->info('Starting data migration from Python database...');

        // Migrate admin users
        $this->migrateAdminUsers($pythonDb);

        // Migrate categories
        $this->migrateCategories($pythonDb);

        // Migrate books
        $this->migrateBooks($pythonDb);

        // Migrate articles
        $this->migrateArticles($pythonDb);

        // Migrate banners
        $this->migrateBanners($pythonDb);

        // Migrate downloads
        $this->migrateDownloads($pythonDb);

        // Migrate nav items
        $this->migrateNavItems($pythonDb);

        // Migrate site settings
        $this->migrateSiteSettings($pythonDb);

        $pythonDb->close();

        $this->command->info('Data migration completed successfully!');
    }

    private function migrateAdminUsers(\SQLite3 $pythonDb): void
    {
        $results = $pythonDb->query("SELECT * FROM admin_user");
        $count = 0;
        while ($row = $results->fetchArray(SQLITE3_ASSOC)) {
            $exists = DB::table('admin_users')->where('username', $row['username'])->exists();
            if (!$exists) {
                DB::table('admin_users')->insert([
                    'username' => $row['username'],
                    'password_hash' => $row['password_hash'],
                    'created_at' => $row['created_at'] ?? now(),
                    'updated_at' => $row['updated_at'] ?? now(),
                ]);
                $count++;
            }
        }
        $this->command->info("Migrated {$count} admin users");
    }

    private function migrateCategories(\SQLite3 $pythonDb): void
    {
        $results = $pythonDb->query("SELECT * FROM category");
        $count = 0;
        while ($row = $results->fetchArray(SQLITE3_ASSOC)) {
            $exists = DB::table('categories')->where('id', $row['id'])->exists();
            if (!$exists) {
                DB::table('categories')->insert([
                    'id' => $row['id'],
                    'name' => $row['name'],
                ]);
                $count++;
            }
        }
        $this->command->info("Migrated {$count} categories");
    }

    private function migrateBooks(\SQLite3 $pythonDb): void
    {
        $results = $pythonDb->query("SELECT * FROM book");
        $count = 0;
        while ($row = $results->fetchArray(SQLITE3_ASSOC)) {
            $exists = DB::table('books')->where('id', $row['id'])->exists();
            if (!$exists) {
                DB::table('books')->insert([
                    'id' => $row['id'],
                    'title' => $row['title'] ?? '',
                    'author' => $row['author'] ?? '',
                    'cover' => $row['cover'] ?? '',
                    'price' => $row['price'] ?? 0,
                    'isbn' => $row['isbn'] ?? '',
                    'publishDate' => $row['publishDate'] ?? '',
                    'category' => $row['category'] ?? '',
                    'description' => $row['description'] ?? '',
                    'onSale' => $row['onSale'] ?? 1,
                    'amazonUrl' => $row['amazonUrl'] ?? '',
                    'relatedIds' => $row['relatedIds'] ?? '[]',
                    'sampleImages' => $row['sampleImages'] ?? '[]',
                    'sortWeight' => $row['sortWeight'] ?? 0,
                    'featured' => $row['featured'] ?? 0,
                ]);
                $count++;
            }
        }
        $this->command->info("Migrated {$count} books");
    }

    private function migrateArticles(\SQLite3 $pythonDb): void
    {
        $results = $pythonDb->query("SELECT * FROM article");
        $count = 0;
        while ($row = $results->fetchArray(SQLITE3_ASSOC)) {
            $exists = DB::table('articles')->where('id', $row['id'])->exists();
            if (!$exists) {
                DB::table('articles')->insert([
                    'id' => $row['id'],
                    'title' => $row['title'] ?? '',
                    'excerpt' => $row['excerpt'] ?? '',
                    'cover' => $row['cover'] ?? '',
                    'body' => $row['body'] ?? '',
                    'category' => $row['category'] ?? '',
                    'publishedAt' => $row['publishedAt'] ?? '',
                    'sortWeight' => $row['sortWeight'] ?? 0,
                    'featured' => $row['featured'] ?? 0,
                ]);
                $count++;
            }
        }
        $this->command->info("Migrated {$count} articles");
    }

    private function migrateBanners(\SQLite3 $pythonDb): void
    {
        $results = $pythonDb->query("SELECT * FROM banner");
        $count = 0;
        while ($row = $results->fetchArray(SQLITE3_ASSOC)) {
            $exists = DB::table('banners')->where('id', $row['id'])->exists();
            if (!$exists) {
                DB::table('banners')->insert([
                    'id' => $row['id'],
                    'image' => $row['image'] ?? '',
                    'title' => $row['title'] ?? '',
                    'link' => $row['link'] ?? '',
                    'order' => $row['order'] ?? 0,
                    'sortWeight' => $row['sortWeight'] ?? 0,
                ]);
                $count++;
            }
        }
        $this->command->info("Migrated {$count} banners");
    }

    private function migrateDownloads(\SQLite3 $pythonDb): void
    {
        $results = $pythonDb->query("SELECT * FROM download");
        $count = 0;
        while ($row = $results->fetchArray(SQLITE3_ASSOC)) {
            $exists = DB::table('downloads')->where('id', $row['id'])->exists();
            if (!$exists) {
                DB::table('downloads')->insert([
                    'id' => $row['id'],
                    'name' => $row['name'] ?? '',
                    'url' => $row['url'] ?? '',
                    'size' => $row['size'] ?? '',
                    'description' => $row['description'] ?? '',
                    'publishedAt' => $row['publishedAt'] ?? '',
                ]);
                $count++;
            }
        }
        $this->command->info("Migrated {$count} downloads");
    }

    private function migrateNavItems(\SQLite3 $pythonDb): void
    {
        $results = $pythonDb->query("SELECT * FROM nav_item");
        $count = 0;
        while ($row = $results->fetchArray(SQLITE3_ASSOC)) {
            $exists = DB::table('nav_items')->where('id', $row['id'])->exists();
            if (!$exists) {
                DB::table('nav_items')->insert([
                    'id' => $row['id'],
                    'label' => $row['label'] ?? '',
                    'to' => $row['to'] ?? '/',
                    'order' => $row['order'] ?? 0,
                    'visible' => $row['visible'] ?? 1,
                ]);
                $count++;
            }
        }
        $this->command->info("Migrated {$count} nav items");
    }

    private function migrateSiteSettings(\SQLite3 $pythonDb): void
    {
        $results = $pythonDb->query("SELECT * FROM site_setting LIMIT 1");
        $row = $results->fetchArray(SQLITE3_ASSOC);

        if ($row) {
            $exists = DB::table('site_settings')->first();
            if (!$exists) {
                DB::table('site_settings')->insert([
                    'name' => $row['name'] ?? '',
                    'intro' => $row['intro'] ?? '',
                    'twitterUrl' => $row['twitterUrl'] ?? '',
                    'twitterText' => $row['twitterText'] ?? '',
                    'email' => $row['email'] ?? '',
                    'address' => $row['address'] ?? '',
                    'phone' => $row['phone'] ?? '',
                    'company' => $row['company'] ?? '[]',
                    'services' => $row['services'] ?? '[]',
                    'clients' => $row['clients'] ?? '[]',
                    'homeSections' => $row['homeSections'] ?? '[]',
                    'logoUrl' => $row['logoUrl'] ?? '',
                    'businessLead' => $row['businessLead'] ?? '',
                    'businessIntro' => $row['businessIntro'] ?? '',
                    'businessNote' => $row['businessNote'] ?? '',
                ]);
                $this->command->info("Migrated site settings");
            } else {
                $this->command->info("Site settings already exist, skipping");
            }
        }
    }
}
