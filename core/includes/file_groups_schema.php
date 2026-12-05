<?php

use Illuminate\Database\Connection;

/**
 * What the file_groups migrations need to know about MySQL / MariaDB, loaded by path so that
 * a migration never depends on the autoloader being rebuilt before it runs.
 *
 * The unique key (document_group, file) has to fit the key limit of the table's storage engine:
 * MyISAM allows 1000 bytes, so a utf8mb4 VARCHAR(255) (1020 bytes) cannot carry it, while
 * utf8mb3 (765) and InnoDB (3072) can. MyISAM is a supported engine: the installers write it into
 * the connection config for older servers, and sites keep it.
 */
return new class {
    public const LENGTH = 255;

    /** Bytes of document_group (INT) in the unique key. */
    private const GROUP_BYTES = 4;

    public function isMysql(Connection $connection): bool
    {
        return in_array($connection->getDriverName(), ['mysql', 'mariadb'], true);
    }

    /**
     * Key limit of a storage engine, in bytes. InnoDB with the DYNAMIC row format (the default
     * since MySQL 5.7.9 / MariaDB 10.2.2) allows 3072; anything else gets the MyISAM limit.
     */
    public function keyLimit(string $engine): int
    {
        return strtolower(trim($engine)) === 'innodb' ? 3072 : 1000;
    }

    /** The longest `file` that keeps the unique key within the limit. */
    public function fittingLength(int $keyLimit, int $bytesPerCharacter): int
    {
        return min(self::LENGTH, intdiv($keyLimit - self::GROUP_BYTES, max(1, $bytesPerCharacter)));
    }

    /** Engine a new table of this connection gets: the connection's own, else the server default. */
    public function newTableEngine(Connection $connection): string
    {
        $engine = trim((string) $connection->getConfig('engine'));
        if ($engine === '') {
            $engine = (string) ($connection->selectOne('SELECT @@default_storage_engine AS engine')->engine ?? '');
        }

        // the config may carry more than the name ("InnoDB ROW_FORMAT=DYNAMIC")
        return strtok($engine, ' ') ?: 'InnoDB';
    }

    /** Character set a new table of this connection gets: the connection's own, else the database default. */
    public function newTableCharset(Connection $connection): ?string
    {
        $charset = trim((string) $connection->getConfig('charset'));
        if ($charset === '') {
            $charset = (string) ($connection->selectOne('SELECT @@character_set_database AS charset')->charset ?? '');
        }

        return $charset === '' ? null : $this->charset($connection, $charset);
    }

    /**
     * The server's name of a character set: MySQL 8.0.30+ lists utf8 only as utf8mb3.
     */
    public function charset(Connection $connection, string $charset): ?string
    {
        foreach (array_unique([$charset, strtolower($charset) === 'utf8' ? 'utf8mb3' : $charset]) as $name) {
            $row = $connection->selectOne(
                'SELECT CHARACTER_SET_NAME AS charset FROM information_schema.CHARACTER_SETS WHERE CHARACTER_SET_NAME = ?',
                [$name]
            );
            if ($row && !empty($row->charset)) {
                return (string) $row->charset;
            }
        }

        return null;
    }

    public function bytesPerCharacter(Connection $connection, string $charset): int
    {
        $row = $connection->selectOne(
            'SELECT MAXLEN AS bytes FROM information_schema.CHARACTER_SETS WHERE CHARACTER_SET_NAME = ?',
            [$charset]
        );

        // unknown: assume the widest, so the key still fits
        return $row && (int) $row->bytes > 0 ? (int) $row->bytes : 4;
    }

    /**
     * The binary collation of a character set, as the server spells it (utf8_bin on MySQL 5.7,
     * utf8mb3_bin on 8.0, utf8mb4_bin rather than utf8mb4_0900_bin).
     */
    public function binaryCollation(Connection $connection, string $charset): ?string
    {
        $row = $connection->selectOne(
            'SELECT COLLATION_NAME AS collation FROM information_schema.COLLATIONS'
            // RIGHT(), not LIKE: under NO_BACKSLASH_ESCAPES a backslash no longer escapes the underscore
            . " WHERE CHARACTER_SET_NAME = ? AND RIGHT(COLLATION_NAME, 4) = '_bin'"
            . " ORDER BY COLLATION_NAME = CONCAT(?, '_bin') DESC, CHAR_LENGTH(COLLATION_NAME), COLLATION_NAME LIMIT 1",
            [$charset, $charset]
        );

        return $row && !empty($row->collation) ? (string) $row->collation : null;
    }

    /** An identifier from information_schema, checked before it goes into DDL. */
    public function identifier(string $value): string
    {
        if (!preg_match('/^[A-Za-z0-9_$]+$/', $value)) {
            throw new InvalidArgumentException('Unexpected identifier: ' . $value);
        }

        return $value;
    }

    /** The ALTER that gives `file` a charset, collation and length, keeping its default. */
    public function modifyFileStatement(string $table, string $charset, string $collation, int $length): string
    {
        return 'ALTER TABLE `' . $this->identifier($table) . '` MODIFY `file` VARCHAR(' . max(1, $length) . ')'
            . ' CHARACTER SET ' . $this->identifier($charset) . ' COLLATE ' . $this->identifier($collation)
            . " NOT NULL DEFAULT ''";
    }
};
