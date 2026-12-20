<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Where a device is installed: an optional block and room.
 * Deleting a block or room keeps the device and just clears its place.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->foreignId('block_id')->nullable()->after('location')->constrained('blocks')->nullOnDelete();
            $table->foreignId('room_id')->nullable()->after('block_id')->constrained('rooms')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('room_id');
            $table->dropConstrainedForeignId('block_id');
        });
    }
};
