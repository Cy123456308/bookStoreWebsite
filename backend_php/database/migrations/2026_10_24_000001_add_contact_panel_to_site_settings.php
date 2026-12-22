<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->string('contactPanelMode')->default('details');
            $table->text('contactPanelText')->nullable();
            $table->string('contactPanelImage', 2048)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn(['contactPanelMode', 'contactPanelText', 'contactPanelImage']);
        });
    }
};
