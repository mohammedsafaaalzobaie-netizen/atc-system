<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_reports', function (Blueprint $table) {
            // المستخدم الذي أنشأ التقرير (يصبح null إذا حُذف حسابه)
            $table->foreignId('user_id')->nullable()->after('type')->constrained()->nullOnDelete();

            // نسخة من اسم الموظف وقت إنشاء التقرير، فيبقى الاسم ظاهراً حتى لو حُذف الحساب أو تغيّر اسمه
            $table->string('employee_name')->nullable()->after('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('daily_reports', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn('employee_name');
        });
    }
};
