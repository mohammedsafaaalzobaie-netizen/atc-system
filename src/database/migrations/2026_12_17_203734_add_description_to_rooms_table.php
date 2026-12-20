<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('rooms', 'description')) {
            return; // already there (e.g. created by an older version of this migration)
        }

        Schema::table('rooms', function (Blueprint $table) {
            $table->text('description')->nullable()->after('room_number');
        });
    }

    public function down(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->dropColumn('description');
        });
    }
};
