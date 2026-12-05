<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * File group keys are paths, and on a case-sensitive file system report.txt and REPORT.txt are two
 * files. A case-insensitive column collation (the database default for utf8mb4_unicode_ci) treats
 * their rows as one, and the unique index then refuses the second one: the copy stays unrestricted.
 *
 * Only the collation changes, to the binary one of the column's own character set. Converting the
 * character set as well (utf8mb3 to utf8mb4) widens the indexed column past the key limit of
 * MyISAM (1000 bytes) or of an old InnoDB row format (767 bytes), and the update stops there.
 */
class MakeFileGroupsFileCaseSensitive extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('file_groups') || DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        $table = DB::getTablePrefix() . 'file_groups';
        $current = DB::selectOne(
            'SELECT CHARACTER_SET_NAME AS charset, COLLATION_NAME AS collation FROM information_schema.COLUMNS'
            . ' WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$table, 'file']
        );
        if (!$current || empty($current->charset) || str_ends_with((string) $current->collation, '_bin')) {
            return;
        }

        $charset = (string) $current->charset;
        // Ask the server how it spells the binary collation: names differ between MySQL and MariaDB versions (utf8 / utf8mb3).
        $binary = DB::selectOne(
            'SELECT COLLATION_NAME AS collation FROM information_schema.COLLATIONS'
            . " WHERE CHARACTER_SET_NAME = ? AND COLLATION_NAME LIKE '%\\_bin'"
            . ' ORDER BY COLLATION_NAME = CONCAT(?, \'_bin\') DESC, CHAR_LENGTH(COLLATION_NAME), COLLATION_NAME LIMIT 1',
            [$charset, $charset]
        );
        if (!$binary || empty($binary->collation)) {
            return;
        }

        DB::statement(static::modifyStatement($table, $charset, (string) $binary->collation));
    }

    /**
     * The ALTER that gives the column a binary collation and keeps its character set.
     */
    public static function modifyStatement(string $table, string $charset, string $collation): string
    {
        foreach ([$table, $charset, $collation] as $identifier) {
            if (!preg_match('/^[A-Za-z0-9_$]+$/', $identifier)) {
                throw new InvalidArgumentException('Unexpected identifier: ' . $identifier);
            }
        }

        return "ALTER TABLE `{$table}` MODIFY `file` VARCHAR(255) CHARACTER SET {$charset} COLLATE {$collation} NOT NULL DEFAULT ''";
    }

    public function down()
    {
        // the case-sensitive column is what the paths need; nothing to restore
    }
}
