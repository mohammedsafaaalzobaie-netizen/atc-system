<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Companies now own routers too (wifis.type = 'company'). The column was an
 * enum of internal/external on some databases, so it becomes a plain string.
 * Existing values are kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wifis', function (Blueprint $table) {
            $table->string('type', 20)->default('internal')->change();
        });
    }

    public function down(): void
    {
        // Left as a string: turning it back into an enum would fail on 'company' rows.
    }
};
