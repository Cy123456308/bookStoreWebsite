<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banners', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('image')->nullable();
            $table->string('title')->nullable();
            $table->string('link')->nullable();
            $table->integer('order')->default(0);
            $table->integer('sortWeight')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banners');
    }
};
