<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->text('intro')->nullable();
            $table->string('twitterUrl')->nullable();
            $table->text('twitterText')->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('phone')->nullable();
            $table->json('company')->nullable();
            $table->json('services')->nullable();
            $table->json('clients')->nullable();
            $table->json('homeSections')->nullable();
            $table->string('logoUrl')->nullable();
            $table->string('businessLead')->nullable();
            $table->text('businessIntro')->nullable();
            $table->text('businessNote')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};
