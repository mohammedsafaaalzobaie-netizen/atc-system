<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_reports', function (Blueprint $table) {
            $table->string('client_name')->nullable();
            $table->text('problem')->nullable();
            $table->text('solution')->nullable();
            $table->text('notes')->nullable();
        });

        // تحويل الأنواع التجريبية القديمة إلى قائمة الأحداث الجديدة
        $map = [
            'complaint'            => 'complain',
            'fix'                  => 'maintenance',
            'receive_from_baghdad' => 'receive_from_atc_baghdad',
            'send'                 => 'forward_to_atc_rumila',
        ];

        foreach ($map as $old => $new) {
            DB::table('daily_reports')->where('type', $old)->update(['type' => $new]);
        }
    }

    public function down(): void
    {
        Schema::table('daily_reports', function (Blueprint $table) {
            $table->dropColumn(['client_name', 'problem', 'solution', 'notes']);
        });
    }
};
