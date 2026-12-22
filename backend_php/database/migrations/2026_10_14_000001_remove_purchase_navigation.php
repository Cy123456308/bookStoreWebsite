<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('nav_items')->where('to', '/shxw')->delete();
    }

    public function down(): void
    {
        // The removed item may have had custom text or ordering, so rollback does not recreate it.
    }
};
