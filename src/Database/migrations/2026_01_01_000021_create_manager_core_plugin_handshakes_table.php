<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// The last time each plugin was heard from, per kind of process. A plugin
// writes its own rows through \ManagerCore\Ecosystem::announce(); Manager Core
// writes the queue worker's rows itself, because a worker boots once and keeps
// whatever code and capabilities it started with until it is restarted.
// plugin_registry.last_seen_at can't answer "has it gone quiet": discovery
// stamps it for any plugin whose class loads.
class CreateManagerCorePluginHandshakesTable extends Migration
{
    private const TABLE = 'manager_core_plugin_handshakes';

    public function up()
    {
        if (!Schema::hasTable(self::TABLE)) {
            Schema::create(self::TABLE, function (Blueprint $table) {
                $table->id();
                $table->string('plugin_name', 100);
                $table->string('context', 16)
                    ->comment('web, console or queue');
                $table->string('source', 16)
                    ->comment('plugin when the plugin announced itself, core when Manager Core observed it');
                $table->string('package', 150)->nullable();
                $table->string('package_version', 64)->nullable()
                    ->comment('What Composer said was installed, to tell a different build from a silent one');
                $table->string('plugin_version', 64)->nullable()
                    ->comment('What the plugin announced, else package_version');
                $table->string('requires_core', 32)->nullable();
                $table->json('capabilities')->nullable();
                $table->timestamp('first_seen_at')->nullable();
                $table->timestamp('last_seen_at')->nullable();
            });
        }

        // Laravel adds a table's indexes after creating it, so a run that
        // stopped in between leaves the table without them.
        if (!$this->hasIndex('mc_handshakes_plugin_context_source_unique')) {
            Schema::table(self::TABLE, function (Blueprint $table) {
                $table->unique(['plugin_name', 'context', 'source'], 'mc_handshakes_plugin_context_source_unique');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists(self::TABLE);
    }

    private function hasIndex(string $index): bool
    {
        try {
            return DB::table('information_schema.STATISTICS')
                ->where('TABLE_SCHEMA', DB::getDatabaseName())
                ->where('TABLE_NAME', self::TABLE)
                ->where('INDEX_NAME', $index)
                ->exists();
        } catch (\Throwable $e) {
            return false;
        }
    }
}
