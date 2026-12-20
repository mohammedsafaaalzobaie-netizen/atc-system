<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_wifi_ssids', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();

            $table->string('ssid_name');
            $table->text('wifi_password')->nullable();                // مشفّرة
            $table->string('band', 12)->default('Dual/Auto');        // 2.4GHz | 5GHz | 6GHz | Dual/Auto
            $table->string('security_type', 30)->nullable();
            $table->unsignedSmallInteger('vlan_id')->nullable();
            $table->boolean('is_hidden')->default(false);
            $table->boolean('is_guest')->default(false);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_wifi_ssids');
    }
};
