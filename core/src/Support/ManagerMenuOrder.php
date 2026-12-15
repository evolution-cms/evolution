<?php declare(strict_types=1);

namespace EvolutionCMS\Support;

use EvolutionCMS\Models\SystemSetting;
use EvolutionCMS\Models\UserSetting;

/**
 * The order managers give the entries of the manager menu by dragging them.
 *
 * Kept as JSON, {parent id: [entry key, ...]}, in one setting: the system setting is the order of the
 * site, the user setting of the same name a manager's own, which wins menu by menu.
 */
class ManagerMenuOrder
{
    public const SETTING = 'manager_menu_order';

    /** The sidebar toggle stays where it is. */
    public const FIXED = 'bars';

    private const MAX_ENTRIES = 500;

    /**
     * Puts the menu rows in the stored order. A menu without one is left exactly as it was.
     *
     * @param array $rows Rows of Frame::$sitemenu: [0] id, [1] parent id, [9] position.
     * @param array $order Menu orders by parent id, see effective().
     * @param array $modules Core::$modulesFromFile.
     */
    public static function apply(array $rows, array $order, array $modules): array
    {
        $aliases = self::moduleKeys($modules);

        foreach ($order as $parent => $keys) {
            $siblings = [];
            foreach ($rows as $index => $row) {
                if (is_array($row) && isset($row[0], $row[1]) && (string) $row[1] === (string) $parent && $row[0] !== self::FIXED) {
                    $siblings[$index] = $row[9] ?? 0;
                }
            }
            if ($siblings === []) {
                continue;
            }

            // entries the order does not know, such as a module installed since, follow as they were
            asort($siblings);
            $rank = array_flip($keys);
            $next = count($rank);
            foreach (array_keys($siblings) as $index) {
                $id = (string) $rows[$index][0];
                $siblings[$index] = $rank[$aliases[$id] ?? $id] ?? $next++;
            }

            foreach ($siblings as $index => $position) {
                $rows[$index][9] = $position + 1;
            }
            foreach ($rows as $index => $row) {
                if (is_array($row) && ($row[0] ?? null) === self::FIXED && (string) ($row[1] ?? '') === (string) $parent) {
                    $rows[$index][9] = 0;
                }
            }
        }

        return $rows;
    }

    /**
     * Stores the entries in the given order without moving the others: an entry this manager does not
     * see, or of a package that is off for now, keeps its place.
     *
     * @param string[] $stored
     * @param string[] $submitted
     * @return string[]
     */
    public static function merge(array $stored, array $submitted): array
    {
        $queue = $submitted;
        foreach ($stored as $index => $key) {
            if (in_array($key, $submitted, true)) {
                $stored[$index] = array_shift($queue);
            }
        }

        return array_values(array_unique(array_merge($stored, $queue)));
    }

    /**
     * Storage keys of the modules registered from code, by menu row id. That id is a hash of the name,
     * which packages translate, so the order would be lost with the manager language: the file is stable.
     *
     * @return array<string, string>
     */
    public static function moduleKeys(array $modules): array
    {
        $roots = [];
        foreach ([dirname(__DIR__, 2), dirname(__DIR__, 3)] as $root) {
            $roots[] = rtrim(strtr((string) (realpath($root) ?: $root), '\\', '/'), '/') . '/';
        }

        $keys = [];
        foreach ($modules as $id => $module) {
            $file = (string) ($module['file'] ?? '');
            $file = strtr((string) (realpath($file) ?: $file), '\\', '/');
            foreach ($roots as $root) {
                if (str_starts_with($file, $root)) {
                    $file = substr($file, strlen($root));
                    break;
                }
            }
            $keys['module' . $id] = 'file:' . $file;
        }

        // two modules of one file can only be told apart by their ids
        $shared = array_filter(array_count_values($keys), static fn (int $count): bool => $count > 1);
        foreach ($keys as $id => $key) {
            if (isset($shared[$key])) {
                $keys[$id] = $key . '#' . $id;
            }
        }

        return $keys;
    }

    /**
     * Checks a dragged menu as the page sends it and turns its row ids into storage keys.
     *
     * @param mixed $ids
     * @return string[]|null Null when it is not a list of menu entries.
     */
    public static function submittedKeys($ids, array $modules): ?array
    {
        if (!is_array($ids) || $ids === [] || count($ids) > self::MAX_ENTRIES) {
            return null;
        }

        $aliases = self::moduleKeys($modules);
        $keys = [];
        foreach ($ids as $id) {
            if (!self::isRowId($id)) {
                return null;
            }
            if ($id !== self::FIXED) {
                $keys[] = $aliases[$id] ?? $id;
            }
        }

        return array_values(array_unique($keys));
    }

    /**
     * @param mixed $id
     */
    public static function isRowId($id): bool
    {
        return is_string($id) && preg_match('/^[^\s<>"\'&]{1,190}$/Du', $id) === 1;
    }

    /**
     * @param mixed $value Stored setting.
     * @return array<string, string[]>
     */
    public static function decode($value): array
    {
        $order = is_string($value) ? json_decode($value, true) : null;
        if (!is_array($order)) {
            return [];
        }

        return array_filter(array_map(
            static fn ($keys): array => is_array($keys) ? array_values(array_filter($keys, 'is_string')) : [],
            $order
        ));
    }

    /**
     * @param array<string, string[]> $site
     * @param array<string, string[]> $personal
     * @return array<string, string[]>
     */
    public static function effective(array $site, array $personal): array
    {
        return $personal + $site;
    }

    /**
     * @return array<string, string[]>
     */
    public static function site(): array
    {
        return self::decode(SystemSetting::query()->where('setting_name', self::SETTING)->value('setting_value'));
    }

    /**
     * @return array<string, string[]>
     */
    public static function personal(int $userId): array
    {
        return self::decode(
            UserSetting::query()->where('user', $userId)->where('setting_name', self::SETTING)->value('setting_value')
        );
    }

    public static function storeSite(array $order): void
    {
        $query = SystemSetting::query();
        $order === []
            ? $query->where('setting_name', self::SETTING)->delete()
            : $query->updateOrCreate(['setting_name' => self::SETTING], ['setting_value' => self::encode($order)]);
    }

    public static function storePersonal(int $userId, array $order): void
    {
        $query = UserSetting::query();
        $order === []
            ? $query->where('user', $userId)->where('setting_name', self::SETTING)->delete()
            : $query->updateOrCreate(
                ['user' => $userId, 'setting_name' => self::SETTING],
                ['setting_value' => self::encode($order)]
            );
    }

    private static function encode(array $order): string
    {
        return json_encode($order, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
