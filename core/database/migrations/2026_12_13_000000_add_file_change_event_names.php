<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * File changes that fired no event in either file manager: a saved file, a new file or folder and an
 * unzipped archive. A fresh install gets them from the seeder; the migration only adds what an
 * installed site lacks, so a repeated run changes nothing.
 */
return new class extends Migration {
    private const EVENTS = [
        ['name' => 'OnBeforeFileBrowserSave', 'service' => 1, 'groupname' => 'File Browser Events'],
        ['name' => 'OnFileBrowserSave', 'service' => 1, 'groupname' => 'File Browser Events'],
        ['name' => 'OnBeforeFileBrowserNewFile', 'service' => 1, 'groupname' => 'File Browser Events'],
        ['name' => 'OnFileBrowserNewFile', 'service' => 1, 'groupname' => 'File Browser Events'],
        ['name' => 'OnBeforeFileBrowserNewFolder', 'service' => 1, 'groupname' => 'File Browser Events'],
        ['name' => 'OnFileBrowserNewFolder', 'service' => 1, 'groupname' => 'File Browser Events'],
        ['name' => 'OnBeforeFileBrowserUnzip', 'service' => 1, 'groupname' => 'File Browser Events'],
        ['name' => 'OnFileBrowserUnzip', 'service' => 1, 'groupname' => 'File Browser Events'],
    ];

    public function up()
    {
        if (!Schema::hasTable('system_eventnames') || !DB::table('system_eventnames')->exists()) {
            return;
        }
        foreach (self::EVENTS as $event) {
            if (!DB::table('system_eventnames')->where('name', $event['name'])->exists()) {
                DB::table('system_eventnames')->insert($event);
            }
        }
    }

    public function down()
    {
        // Registrations may predate this migration or have plugin bindings.
    }
};
