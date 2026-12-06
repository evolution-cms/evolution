<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * server_offset_time 0 was the installer's seed, not a choice: it becomes empty, the automatic
 * mode, in which the legacy layer works in the site timezone (EvolutionCMS\Support\ServerOffset).
 * Stored times need no conversion: an offset of 0 added nothing to them. A site on UTC sees no
 * change; elsewhere the manager shows and reads dates in the site timezone instead of UTC, as
 * date() and the front end already did. Other numbers stay as they are.
 *
 * A migration runs once, so a 0 an administrator sets afterwards is kept.
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('system_settings')) {
            return;
        }

        DB::table('system_settings')
            ->where('setting_name', 'server_offset_time')
            ->where('setting_value', '0')
            ->update(['setting_value' => '']);
    }

    public function down(): void
    {
        // an empty value and 0 store the same times; nothing to undo
    }
};
