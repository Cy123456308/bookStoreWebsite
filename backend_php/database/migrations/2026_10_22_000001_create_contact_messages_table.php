<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 254)->nullable();
            $table->string('phone', 60)->nullable();
            $table->string('organization')->nullable();
            $table->string('postalCode', 30)->nullable();
            $table->string('address', 500)->nullable();
            $table->string('subject', 100)->nullable();
            $table->text('message');
            $table->timestamp('createdAt');
            $table->timestamp('readAt')->nullable();
            $table->index('createdAt');
            $table->index('readAt');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
    }
};
