<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Brings the blocks / rooms / companies / wifis tables to the shape the
 * application expects, whatever state an existing database is in.
 *
 * Earlier versions of these tables were created by hand or by older
 * migrations, so on some databases columns are missing (for example
 * rooms.description, which made adding a room fail). Every step here checks
 * first, so it is safe on a new database and on an old one, and safe to run
 * more than once. Nothing is deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->blocks();
        $this->rooms();
        $this->companies();
        $this->wifis();
        $this->foreignKeys();
        $this->utf8mb4();
    }

    public function down(): void
    {
        // Only the index added here is removed; the columns belong to the
        // original create migrations and stay.
        if (Schema::hasTable('rooms') && Schema::hasIndex('rooms', 'rooms_block_id_room_number_unique')) {
            Schema::table('rooms', fn (Blueprint $table) => $table->dropUnique('rooms_block_id_room_number_unique'));
        }
    }

    private function blocks(): void
    {
        if (! Schema::hasTable('blocks')) {
            Schema::create('blocks', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->text('description')->nullable();
                $table->timestamps();
            });

            return;
        }

        $this->addMissing('blocks', [
            'name' => fn (Blueprint $t) => $t->string('name')->default(''),
            'description' => fn (Blueprint $t) => $t->text('description')->nullable(),
        ]);
        $this->addTimestamps('blocks');
    }

    private function rooms(): void
    {
        if (! Schema::hasTable('rooms')) {
            Schema::create('rooms', function (Blueprint $table) {
                $table->id();
                $table->foreignId('block_id')->constrained('blocks')->cascadeOnDelete();
                $table->string('room_number');
                $table->text('description')->nullable();
                $table->timestamps();
                $table->unique(['block_id', 'room_number']);
            });

            return;
        }

        $this->addMissing('rooms', [
            'block_id' => fn (Blueprint $t) => $t->foreignId('block_id')->nullable()->constrained('blocks')->cascadeOnDelete(),
            'room_number' => fn (Blueprint $t) => $t->string('room_number')->default(''),
            'description' => fn (Blueprint $t) => $t->text('description')->nullable(),
        ]);
        $this->addTimestamps('rooms');

        // The same room number twice in one block is a data-entry mistake.
        // Add the rule only when the table has no such duplicates already;
        // otherwise leave a note in the log (the form also checks it).
        if (! Schema::hasIndex('rooms', 'rooms_block_id_room_number_unique')) {
            $duplicates = DB::table('rooms')
                ->select('block_id', 'room_number', DB::raw('COUNT(*) as total'))
                ->groupBy('block_id', 'room_number')
                ->havingRaw('COUNT(*) > 1')
                ->get();

            if ($duplicates->isEmpty()) {
                Schema::table('rooms', fn (Blueprint $table) => $table->unique(['block_id', 'room_number']));
            } else {
                Log::warning('rooms: duplicate room numbers in the same block; unique index not added.', $duplicates->toArray());
            }
        }
    }

    private function companies(): void
    {
        if (! Schema::hasTable('companies')) {
            Schema::create('companies', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('phone')->nullable();
                $table->text('description')->nullable();
                $table->timestamps();
            });

            return;
        }

        $this->addMissing('companies', [
            'name' => fn (Blueprint $t) => $t->string('name')->default(''),
            'phone' => fn (Blueprint $t) => $t->string('phone')->nullable(),
            'description' => fn (Blueprint $t) => $t->text('description')->nullable(),
        ]);
        $this->addTimestamps('companies');
    }

    private function wifis(): void
    {
        if (! Schema::hasTable('wifis')) {
            Schema::create('wifis', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('password');
                $table->foreignId('block_id')->constrained('blocks')->cascadeOnDelete();
                $table->foreignId('room_id')->nullable()->constrained('rooms')->nullOnDelete();
                $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
                $table->enum('type', ['internal', 'external'])->default('internal');
                $table->text('description')->nullable();
                $table->timestamps();
            });

            return;
        }

        $this->addMissing('wifis', [
            'name' => fn (Blueprint $t) => $t->string('name')->default(''),
            'password' => fn (Blueprint $t) => $t->string('password')->default(''),
            'block_id' => fn (Blueprint $t) => $t->foreignId('block_id')->nullable()->constrained('blocks')->cascadeOnDelete(),
            'room_id' => fn (Blueprint $t) => $t->foreignId('room_id')->nullable()->constrained('rooms')->nullOnDelete(),
            'company_id' => fn (Blueprint $t) => $t->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete(),
            'type' => fn (Blueprint $t) => $t->string('type', 20)->default('internal'),
            'description' => fn (Blueprint $t) => $t->text('description')->nullable(),
        ]);
        $this->addTimestamps('wifis');
    }

    /**
     * Tables made by hand may lack the links between them. Without them a
     * deleted block or room leaves broken rows behind. Rows that already point
     * to something missing are fixed first (optional links are emptied);
     * if a required link is broken, that key is skipped and logged.
     */
    private function foreignKeys(): void
    {
        $links = [
            // table, column, parent, on delete, may be emptied
            ['rooms', 'block_id', 'blocks', 'cascade', false],
            ['wifis', 'block_id', 'blocks', 'cascade', false],
            ['wifis', 'room_id', 'rooms', 'set null', true],
            ['wifis', 'company_id', 'companies', 'set null', true],
        ];

        foreach ($links as [$table, $column, $parent, $onDelete, $nullable]) {
            $exists = collect(Schema::getForeignKeys($table))
                ->contains(fn (array $fk) => $fk['columns'] === [$column]);

            if ($exists) {
                continue;
            }

            $orphans = DB::table($table)
                ->whereNotNull($column)
                ->whereNotIn($column, DB::table($parent)->select('id'));

            if ($nullable) {
                $orphans->update([$column => null]);
            } elseif ($orphans->exists()) {
                Log::warning("{$table}.{$column}: rows point to a missing {$parent} row; foreign key not added.", $orphans->pluck('id')->all());

                continue;
            }

            Schema::table($table, function (Blueprint $t) use ($column, $parent, $onDelete) {
                $t->foreign($column)->references('id')->on($parent)->onDelete($onDelete);
            });
        }
    }

    /**
     * Arabic text needs utf8mb4; tables created with another character set
     * (often latin1 on older MySQL servers) store it as "???".
     */
    private function utf8mb4(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        foreach (['blocks', 'rooms', 'companies', 'wifis'] as $table) {
            $collation = DB::table('information_schema.tables')
                ->where('table_schema', DB::getDatabaseName())
                ->where('table_name', $table)
                ->value('table_collation');

            if ($collation && ! str_starts_with($collation, 'utf8mb4')) {
                DB::statement("ALTER TABLE `{$table}` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            }
        }
    }

    /** @param array<string, callable(Blueprint): mixed> $columns */
    private function addMissing(string $table, array $columns): void
    {
        foreach ($columns as $column => $define) {
            if (! Schema::hasColumn($table, $column)) {
                Schema::table($table, fn (Blueprint $t) => $define($t));
            }
        }
    }

    private function addTimestamps(string $table): void
    {
        foreach (['created_at', 'updated_at'] as $column) {
            if (! Schema::hasColumn($table, $column)) {
                Schema::table($table, fn (Blueprint $t) => $t->timestamp($column)->nullable());
            }
        }
    }
};
