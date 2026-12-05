<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * File group keys are paths, and on a case-sensitive file system report.txt and REPORT.txt are two
 * files. A case-insensitive column collation (the database default for utf8mb4_unicode_ci) treats
 * their rows as one, and the unique index then refuses the second one: the copy stays unrestricted.
 *
 * Only the collation changes, to the binary one of the column's own character set; length and
 * character set stay. Converting utf8mb3 to utf8mb4 would widen the indexed column past the key
 * limit of MyISAM (1000 bytes), and the update would stop there.
 */
class MakeFileGroupsFileCaseSensitive extends Migration
{
    public function up()
    {
        $connection = DB::connection();
        $schema = require EVO_CORE_PATH . 'includes/file_groups_schema.php';
        if (!Schema::hasTable('file_groups') || !$schema->isMysql($connection)) {
            return;
        }

        $table = DB::getTablePrefix() . 'file_groups';
        $current = $connection->selectOne(
            'SELECT CHARACTER_SET_NAME AS charset, COLLATION_NAME AS collation, CHARACTER_MAXIMUM_LENGTH AS length'
            . ' FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$table, 'file']
        );
        if (!$current || empty($current->charset) || str_ends_with((string) $current->collation, '_bin')) {
            return;
        }

        $collation = $schema->binaryCollation($connection, (string) $current->charset);
        if ($collation === null) {
            return;
        }

        $connection->statement($schema->modifyFileStatement(
            $table,
            (string) $current->charset,
            $collation,
            (int) $current->length ?: $schema::LENGTH
        ));
    }

    public function down()
    {
        // the case-sensitive column is what the paths need; nothing to restore
    }
}
