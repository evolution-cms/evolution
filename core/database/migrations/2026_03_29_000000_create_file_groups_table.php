<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateFileGroupsTable extends Migration {
    public function up() {
        if (Schema::hasTable('file_groups')) {
            return;
        }

        // File group keys are paths and must stay case-sensitive; on MySQL the column takes the
        // binary collation of the connection's charset, and on MyISAM a length its key limit allows.
        $length = 255;
        $collation = null;
        $connection = DB::connection();
        $schema = require EVO_CORE_PATH . 'includes/file_groups_schema.php';
        if ($schema->isMysql($connection)) {
            $charset = $schema->newTableCharset($connection);
            if ($charset !== null) {
                $collation = $schema->binaryCollation($connection, $charset);
                $length = $schema->fittingLength(
                    $schema->keyLimit($schema->newTableEngine($connection)),
                    $schema->bytesPerCharacter($connection, $charset)
                );
            }
        }

        Schema::create('file_groups', function(Blueprint $table) use ($length, $collation) {
            $indexPrefix = \DB::getTablePrefix() . $table->getTable();
            $table->integer('id', true);
            $table->integer('document_group')->default(0)->index("{$indexPrefix}_document_group");
            $file = $table->string('file', $length)->default('')->index("{$indexPrefix}_file");
            if ($collation !== null) {
                $file->collation($collation);
            }
            $table->unique(['document_group', 'file'], "{$indexPrefix}_ix_fg_id");
        });
    }
    public function down() {
        Schema::dropIfExists('file_groups');
    }
}
