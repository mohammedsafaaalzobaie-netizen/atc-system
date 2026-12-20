<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * External Wi-Fi networks cover the whole camp, so they no longer belong to
 * a block: wifis.block_id becomes optional. Nothing is deleted; external
 * networks that already have a block keep it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wifis', function (Blueprint $table) {
            $table->unsignedBigInteger('block_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Can only be made required again when every row has a block.
        if (\Illuminate\Support\Facades\DB::table('wifis')->whereNull('block_id')->exists()) {
            return;
        }

        Schema::table('wifis', function (Blueprint $table) {
            $table->unsignedBigInteger('block_id')->nullable(false)->change();
        });
    }
};
