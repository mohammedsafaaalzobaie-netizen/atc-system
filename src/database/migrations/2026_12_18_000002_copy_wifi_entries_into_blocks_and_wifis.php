<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The "Wi-Fi info" pages used to read a separate table (wifi_entries) that no
 * form ever wrote to, so networks added on a block page never appeared there.
 * Those pages now read the real tables (blocks, rooms, companies, wifis).
 *
 * This copies any rows that were put into wifi_entries by hand into the real
 * tables, so nothing is lost. Entries without a block go into a block named
 * "غير مصنّف" (Unassigned) to be moved later. wifi_entries itself is kept.
 */
return new class extends Migration
{
    private const UNASSIGNED_BLOCK = 'غير مصنّف';

    public function up(): void
    {
        if (! Schema::hasTable('wifi_entries') || ! Schema::hasTable('wifis')) {
            return;
        }

        $now = now();

        DB::table('wifi_entries')->orderBy('id')->each(function ($entry) use ($now) {
            $blockName = trim((string) $entry->block_name) !== '' ? trim($entry->block_name) : self::UNASSIGNED_BLOCK;
            $blockId = $this->findOrInsert('blocks', ['name' => $blockName], $now);

            $roomId = null;
            if ($entry->type === 'room' && trim((string) $entry->room_number) !== '') {
                $roomId = $this->findOrInsert('rooms', ['block_id' => $blockId, 'room_number' => trim($entry->room_number)], $now);
            }

            $companyId = null;
            if (trim((string) $entry->company_name) !== '') {
                $companyId = $this->findOrInsert('companies', ['name' => trim($entry->company_name)], $now);
            }

            $description = collect([
                $entry->name ? 'الاسم: '.$entry->name : null,
                $entry->ip_address ? 'IP: '.$entry->ip_address : null,
                $entry->notes,
            ])->filter()->implode("\n");

            $wifi = [
                'name' => $entry->ssid,
                'password' => (string) $entry->password,
                'block_id' => $blockId,
                'room_id' => $roomId,
            ];

            if (DB::table('wifis')->where($wifi)->exists()) {
                return; // already copied
            }

            DB::table('wifis')->insert($wifi + [
                'company_id' => $companyId,
                'type' => $entry->type === 'outdoor' ? 'external' : 'internal',
                'description' => $description !== '' ? $description : null,
                'created_at' => $entry->created_at ?? $now,
                'updated_at' => $now,
            ]);
        });
    }

    public function down(): void
    {
        // Copied rows are ordinary data now; nothing to undo.
    }

    /** @param array<string, mixed> $match */
    private function findOrInsert(string $table, array $match, $now): int
    {
        $id = DB::table($table)->where($match)->value('id');

        return $id ?? DB::table($table)->insertGetId($match + ['created_at' => $now, 'updated_at' => $now]);
    }
};
