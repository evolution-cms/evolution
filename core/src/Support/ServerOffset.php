<?php

namespace EvolutionCMS\Support;

use Carbon\Carbon;
use Illuminate\Database\ConnectionInterface;

/**
 * The legacy server_offset_time setting.
 *
 * Empty (the default) is automatic: no offset at all, Unix timestamps are stored as they are, and the
 * legacy layer (toDateFormat(), toTimeStamp() and the manager's displays) works in the site timezone,
 * daylight saving time included, just as date() does.
 *
 * A number, 0 included, is the old model: the offset in seconds from UTC. Timestamps are written as
 * UTC plus the offset, and the legacy layer shows and reads them as UTC, never in the server's or the
 * site's timezone.
 *
 * @since 3.5.13
 */
final class ServerOffset
{
    public const SETTING = 'server_offset_time';

    /**
     * Columns every writer fills with the offset added (time() + server_offset_time): logEvent() alone.
     * Not the createdon / editedon of documents and elements: the SiteContent model and Eloquent's own
     * timestamps store plain time(), the manager's element processors add the offset, so those columns
     * hold both and no shift is right for all of their rows.
     */
    public const RECORDED_COLUMNS = [
        'event_log' => ['createdon'],
    ];

    /** Wall-clock times typed in the manager and read through toTimeStamp(). */
    public const SCHEDULE_COLUMNS = [
        'site_content' => ['pub_date', 'unpub_date'],
    ];

    /**
     * Whether a stored value means "automatic": empty or missing.
     */
    public static function isAutomatic(mixed $stored): bool
    {
        return $stored === null || (is_string($stored) && trim($stored) === '');
    }

    /**
     * The offset in seconds a stored value stands for.
     */
    public static function seconds(mixed $stored): int
    {
        return self::isAutomatic($stored) ? 0 : (int) $stored;
    }

    /**
     * The timezone the legacy layer shows and reads timestamps in.
     */
    public static function timezone(bool $automatic, mixed $siteTimezone): string
    {
        return $automatic ? SiteTimezone::resolve($siteTimezone) : 'UTC';
    }

    /**
     * Rewrite the stored times for a change between automatic and a number.
     *
     * Recorded times lose or gain the offset they were written with. Typed times keep their wall
     * clock: what read as 10:00 before reads as 10:00 after, in the site timezone with its daylight
     * saving time. A change between two numbers rewrites nothing, as before, and neither does one
     * between 0 and automatic (the update's own switch of the seeded 0).
     *
     * @return int Rows changed.
     */
    public static function convertStoredTimes(ConnectionInterface $db, mixed $from, mixed $to, mixed $siteTimezone): int
    {
        $fromAutomatic = self::isAutomatic($from);
        // an offset of 0 added nothing, and its UTC wall clock was not local time: nothing to rewrite
        if ($fromAutomatic === self::isAutomatic($to) || self::seconds($fromAutomatic ? $to : $from) === 0) {
            return 0;
        }

        $timezone = SiteTimezone::resolve($siteTimezone);
        // to automatic: subtract the old offset; to a number: add the new one
        $delta = $fromAutomatic ? self::seconds($to) : -self::seconds($from);
        $schema = $db->getSchemaBuilder();
        $changed = 0;

        foreach (self::RECORDED_COLUMNS as $table => $columns) {
            if (!$schema->hasTable($table)) {
                continue;
            }
            foreach ($columns as $column) {
                if ($delta === 0 || !$schema->hasColumn($table, $column)) {
                    continue;
                }
                $wrapped = $db->getQueryGrammar()->wrap($column);
                $changed += $db->table($table)->where($column, '>', 0)
                    ->update([$column => $db->raw($wrapped . ' + ' . $delta)]);
            }
        }

        foreach (self::SCHEDULE_COLUMNS as $table => $columns) {
            if (!$schema->hasTable($table)) {
                continue;
            }
            foreach ($columns as $column) {
                if (!$schema->hasColumn($table, $column)) {
                    continue;
                }
                $rows = $db->table($table)->where($column, '>', 0)->pluck($column, 'id');
                foreach ($rows as $id => $value) {
                    $converted = $fromAutomatic
                        ? self::wallClockAsUtc((int) $value, $timezone)
                        : self::utcWallClockIn((int) $value, $timezone);
                    if ($converted !== (int) $value) {
                        $changed += $db->table($table)->where('id', $id)->update([$column => $converted]);
                    }
                }
            }
        }

        return $changed;
    }

    /**
     * A Unix time as the legacy numeric model stores it: its wall clock in $timezone, read as UTC.
     */
    public static function wallClockAsUtc(int $timestamp, string $timezone): int
    {
        return Carbon::createFromFormat('Y-m-d H:i:s', Carbon::createFromTimestamp($timestamp, $timezone)->format('Y-m-d H:i:s'), 'UTC')->getTimestamp();
    }

    /**
     * A legacy numeric timestamp (wall clock read as UTC) as the Unix time of that wall clock in $timezone.
     */
    public static function utcWallClockIn(int $timestamp, string $timezone): int
    {
        return Carbon::createFromFormat('Y-m-d H:i:s', gmdate('Y-m-d H:i:s', $timestamp), $timezone)->getTimestamp();
    }
}
