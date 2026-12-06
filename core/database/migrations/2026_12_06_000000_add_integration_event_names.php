<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Events for integrations (CDN purge, analytics, intrusion blocking): a failed manager login, a cleared
 * cache, a sorted folder and a manager path no route takes. A fresh install gets them from the seeder;
 * the migration only adds what an installed site lacks, so a repeated run changes nothing.
 */
return new class extends Migration {
    private const EVENTS = [
        ['name' => 'OnManagerLoginFailed', 'service' => 2, 'groupname' => ''],
        ['name' => 'OnCacheCleared', 'service' => 4, 'groupname' => ''],
        ['name' => 'OnDocSort', 'service' => 1, 'groupname' => 'Documents'],
        ['name' => 'OnManagerPageNotFound', 'service' => 2, 'groupname' => ''],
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
        if (Schema::hasTable('system_eventnames')) {
            DB::table('system_eventnames')->whereIn('name', array_column(self::EVENTS, 'name'))->delete();
        }
    }
};
