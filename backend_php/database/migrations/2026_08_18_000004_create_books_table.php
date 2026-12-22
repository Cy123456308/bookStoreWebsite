<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('title')->default('');
            $table->string('author')->default('');
            $table->string('cover')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->string('isbn')->nullable();
            $table->string('publishDate')->nullable();
            $table->string('category')->nullable()->index();
            $table->text('description')->nullable();
            $table->boolean('onSale')->default(true);
            $table->string('amazonUrl')->nullable();
            $table->json('relatedIds')->nullable();
            $table->json('sampleImages')->nullable();
            $table->integer('sortWeight')->default(0);
            $table->boolean('featured')->default(false);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
