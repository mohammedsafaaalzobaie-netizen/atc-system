<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('wifi_entries', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['room', 'company', 'outdoor']);
            $table->string('block_name')->nullable()->index();
            $table->string('room_number')->nullable();
            $table->string('company_name')->nullable()->index();
            $table->string('name')->nullable();
            $table->string('ssid');
            $table->text('password');
            $table->string('ip_address')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wifi_entries');
    }
};
