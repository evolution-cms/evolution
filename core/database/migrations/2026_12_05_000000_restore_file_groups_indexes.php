<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Before the create migration knew the MyISAM key limit, a MyISAM site with a utf8mb4 connection got
 * file_groups without its indexes: the unique key (document_group, file VARCHAR(255)) needs 1024 bytes,
 * the CREATE failed after the table existed, and the next migrate skipped the existing table. Such a
 * table takes duplicate rows and is read without an index.
 *
 * This puts the indexes back: `file` is shortened to the length the key limit allows (only when no
 * stored path is longer), duplicate rows are dropped, keeping the oldest, and the missing indexes are
 * added. A table with all its indexes is left alone.
 */
class RestoreFileGroupsIndexes extends Migration
{
    public function up()
    {
        $connection = DB::connection();
        $schema = require EVO_CORE_PATH . 'includes/file_groups_schema.php';
        if (!Schema::hasTable('file_groups') || !$schema->isMysql($connection)) {
            return;
        }

        $table = $schema->identifier(DB::getTablePrefix() . 'file_groups');
        $indexes = $this->indexes($connection, $table);
        $hasGroup = in_array(['document_group'], $indexes['all'], true);
        $hasFile = in_array(['file'], $indexes['all'], true);
        $hasUnique = in_array(['document_group', 'file'], $indexes['unique'], true);
        if ($hasGroup && $hasFile && $hasUnique) {
            return;
        }

        $column = $connection->selectOne(
            'SELECT c.CHARACTER_SET_NAME AS charset, c.COLLATION_NAME AS collation, c.CHARACTER_MAXIMUM_LENGTH AS length, t.ENGINE AS engine'
            . ' FROM information_schema.COLUMNS c JOIN information_schema.TABLES t ON t.TABLE_SCHEMA = c.TABLE_SCHEMA AND t.TABLE_NAME = c.TABLE_NAME'
            . ' WHERE c.TABLE_SCHEMA = DATABASE() AND c.TABLE_NAME = ? AND c.COLUMN_NAME = ?',
            [$table, 'file']
        );
        if (!$column || empty($column->charset) || empty($column->collation)) {
            return;
        }

        $length = (int) $column->length;
        $fits = $schema->fittingLength(
            $schema->keyLimit((string) $column->engine),
            $schema->bytesPerCharacter($connection, (string) $column->charset)
        );
        if ($length > $fits && (!$hasFile || !$hasUnique)) {
            $longest = (int) ($connection->selectOne("SELECT MAX(CHAR_LENGTH(`file`)) AS longest FROM `{$table}`")->longest ?? 0);
            if ($longest > $fits) {
                // shortening would cut stored paths: keep the rows, restore what fits
                $this->report("file_groups keeps no index on `file`: a stored path has {$longest} characters,"
                    . " the {$column->engine} key limit allows {$fits}.");
                $hasFile = $hasUnique = true;
            } else {
                $connection->statement($schema->modifyFileStatement($table, (string) $column->charset, (string) $column->collation, $fits));
            }
        }

        if (!$hasUnique) {
            // the unique key compares as the column does (binary after 2026_10_11): keep the oldest row of each pair
            $connection->statement(
                "DELETE newer FROM `{$table}` newer JOIN `{$table}` older"
                . ' ON older.document_group = newer.document_group AND older.`file` = newer.`file` AND older.id < newer.id'
            );
        }

        $prefix = $table;
        Schema::table('file_groups', function ($blueprint) use ($prefix, $hasGroup, $hasFile, $hasUnique) {
            if (!$hasGroup) {
                $blueprint->index('document_group', "{$prefix}_document_group");
            }
            if (!$hasFile) {
                $blueprint->index('file', "{$prefix}_file");
            }
            if (!$hasUnique) {
                $blueprint->unique(['document_group', 'file'], "{$prefix}_ix_fg_id");
            }
        });
    }

    public function down()
    {
        // the indexes belong to the table; nothing to restore
    }

    /**
     * Columns of each index, in key order: every index under 'all', unique ones also under 'unique'.
     */
    private function indexes($connection, string $table): array
    {
        $keys = [];
        $unique = [];
        foreach ($connection->select("SHOW INDEX FROM `{$table}`") as $row) {
            $row = array_change_key_case((array) $row, CASE_LOWER);
            $keys[$row['key_name']][(int) $row['seq_in_index']] = $row['column_name'];
            if ((int) $row['non_unique'] === 0) {
                $unique[$row['key_name']] = true;
            }
        }

        $all = [];
        $uniqueColumns = [];
        foreach ($keys as $name => $columns) {
            ksort($columns);
            $all[] = array_values($columns);
            if (isset($unique[$name])) {
                $uniqueColumns[] = array_values($columns);
            }
        }

        return ['all' => $all, 'unique' => $uniqueColumns];
    }

    private function report(string $message): void
    {
        // the event log exists only where the CMS itself runs the migration
        $app = \Illuminate\Support\Facades\Facade::getFacadeApplication();
        if ($app instanceof \EvolutionCMS\Core) {
            try {
                $app->logEvent(0, 2, $message, 'Migrations');
            } catch (\Throwable $exception) {
            }
        }
    }
}
