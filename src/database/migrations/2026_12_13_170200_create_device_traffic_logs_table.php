<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_traffic_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();

            $table->string('interface_name')->nullable();
            $table->unsignedBigInteger('rx_bps')->default(0);
            $table->unsignedBigInteger('tx_bps')->default(0);
            $table->decimal('ping_ms', 8, 2)->nullable();
            $table->decimal('packet_loss', 5, 2)->nullable();         // نسبة مئوية 0 - 100
            $table->timestamp('recorded_at');

            // جدول كبير النمو: بلا created_at/updated_at، والفهرس المركّب لاستعلامات الرسم البياني
            $table->index(['device_id', 'recorded_at']);
            $table->index('recorded_at');                              // للحذف الدوري للسجلات القديمة
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_traffic_logs');
    }
};
