<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * سجل التوقف: صف لكل مرة ينقطع فيها جهاز، ended_at فارغ ما دام منقطعاً.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_outages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();

            $table->index(['device_id', 'started_at']);
            $table->index(['device_id', 'ended_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_outages');
    }
};
