<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rights_books', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('title');
            $table->string('author');
            $table->string('publisher');
            $table->text('cover');
            $table->text('publisherUrl');
            $table->integer('sortOrder')->default(0);
            $table->boolean('visible')->default(true);
        });

        Schema::table('site_settings', function (Blueprint $table) {
            $table->text('rightsIntro')->nullable();
            $table->text('rightsProcess')->nullable();
            $table->text('rightsClosing')->nullable();
        });

        if (!DB::table('nav_items')->where('to', '/rights')->exists()) {
            $purchase = DB::table('nav_items')->where('to', '/shxw')->first();
            $order = $purchase ? $purchase->order + 1 : 6;
            DB::table('nav_items')->where('order', '>=', $order)->increment('order');
            DB::table('nav_items')->insert([
                'id' => 'nav-rights', 'label' => '著作権代理', 'to' => '/rights',
                'order' => $order, 'visible' => true,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('nav_items')->where('id', 'nav-rights')->delete();
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn(['rightsIntro', 'rightsProcess', 'rightsClosing']);
        });
        Schema::dropIfExists('rights_books');
    }
};
