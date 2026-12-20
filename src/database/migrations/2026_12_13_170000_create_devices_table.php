<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();

            // الهوية والتصنيف
            $table->string('name');
            $table->string('hostname')->nullable();
            $table->string('device_category', 30)->default('other')->index();
            $table->string('protocol', 30)->default('icmp_ping')->index();

            // الشركة والموقع
            $table->string('vendor')->nullable();
            $table->string('model')->nullable();
            $table->string('serial_number')->nullable();
            $table->string('location')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            // الشبكة والمنافذ (45 حرفاً تكفي IPv6)
            $table->string('ip_address', 45)->index();
            $table->string('subnet_cidr', 50)->nullable();
            $table->string('gateway_ip', 45)->nullable();
            $table->string('mac_address', 17)->nullable();
            $table->string('monitored_interface')->nullable();
            $table->unsignedInteger('interface_index')->nullable();

            // SNMP: الحقول الحساسة تُخزَّن مشفّرة، لذلك نوعها text
            $table->text('snmp_community')->nullable();
            $table->unsignedSmallInteger('snmp_port')->default(161);
            $table->text('snmp_v3_user')->nullable();
            $table->string('snmp_v3_auth_protocol', 20)->nullable();
            $table->text('snmp_v3_auth_pass')->nullable();
            $table->string('snmp_v3_priv_protocol', 20)->nullable();
            $table->text('snmp_v3_priv_pass')->nullable();

            // الدخول والـ API
            $table->string('username')->nullable();
            $table->text('password')->nullable();
            $table->unsignedSmallInteger('api_port')->default(8728);
            $table->unsignedSmallInteger('winbox_port')->default(8291);
            $table->unsignedSmallInteger('ssh_port')->default(22);
            $table->unsignedSmallInteger('web_port')->default(80);
            $table->boolean('use_ssl')->default(false);

            // الحالة والمراقبة الحية
            $table->string('status', 20)->default('offline')->index();
            $table->boolean('is_monitoring_enabled')->default(true);
            $table->unsignedInteger('check_interval_seconds')->default(60);
            $table->decimal('last_ping_ms', 8, 2)->nullable();
            $table->decimal('cpu_usage', 5, 2)->nullable();
            $table->decimal('memory_usage', 5, 2)->nullable();
            $table->unsignedBigInteger('uptime')->nullable();               // بالثواني
            $table->unsignedBigInteger('current_rx_bps')->default(0);
            $table->unsignedBigInteger('current_tx_bps')->default(0);
            $table->timestamp('last_seen_at')->nullable();

            // إضافات يحتاجها محرك الفحص (غير موجودة في القائمة الأصلية)
            $table->timestamp('last_polled_at')->nullable();               // لاحترام check_interval_seconds
            $table->unsignedTinyInteger('consecutive_failures')->default(0); // لا نعلن Offline من أول فشل
            $table->unsignedBigInteger('last_rx_octets')->nullable();       // آخر قراءة عدّاد SNMP لحساب السرعة
            $table->unsignedBigInteger('last_tx_octets')->nullable();
            $table->timestamp('counters_at')->nullable();

            // إدارية
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_monitoring_enabled', 'last_polled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
