<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('downloads', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('name')->default('');
            $table->string('url')->nullable();
            $table->string('size')->nullable();
            $table->string('description')->nullable();
            $table->string('publishedAt')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('downloads');
    }
};
