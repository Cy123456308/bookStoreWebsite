<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('title')->default('');
            $table->string('excerpt')->nullable();
            $table->string('cover')->nullable();
            $table->text('body')->nullable();
            $table->string('category')->nullable();
            $table->string('publishedAt')->nullable();
            $table->integer('sortWeight')->default(0);
            $table->boolean('featured')->default(false);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
