<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('rooms')) {
            return; // already there (e.g. created by an older version of this migration)
        }

        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
              $table->foreignId('block_id')
            ->constrained('blocks')
            ->cascadeOnDelete();
            $table->string('room_number');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
