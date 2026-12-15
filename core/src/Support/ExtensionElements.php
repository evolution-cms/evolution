<?php declare(strict_types=1);

namespace EvolutionCMS\Support;

use Closure;
use EvolutionCMS\Core;
use Illuminate\Support\Collection;
use ReflectionClass;
use ReflectionException;
use ReflectionFunction;

/**
 * Elements that extensions register from code. They have no database row, so the Elements page
 * lists them apart from its own: there is nothing to edit, disable or delete.
 *
 * Every item is ['name', 'description', 'icon', 'url']; an empty icon is the one of the tab, an empty
 * url means no link.
 */
class ExtensionElements
{
    public static function snippets(Core $core): Collection
    {
        return self::registered($core->elementsFromCode['snippet']);
    }

    public static function chunks(Core $core): Collection
    {
        return self::registered($core->elementsFromCode['chunk']);
    }

    /**
     * @param bool $canRun Whether the manager may run modules; otherwise the items carry no link.
     */
    public static function modules(Core $core, int $roleId, bool $canRun, string $token): Collection
    {
        return self::sorted(array_map(static fn (array $module): array => [
            'name' => (string) $module['name'],
            'description' => self::packageOf((string) $module['file']),
            'icon' => (string) $module['icon'],
            'url' => $canRun ? ModuleAccess::fileModuleUrl($module, $token) : '',
        ], ModuleAccess::listedFileModules($roleId, $core->modulesFromFile)));
    }

    /**
     * Listeners of CMS events. They have no name of their own, so a file of listeners is one plugin.
     *
     * @param array $listeners Dispatcher::getRawListeners()
     */
    public static function plugins(array $listeners): Collection
    {
        $events = [];
        foreach ($listeners as $event => $eventListeners) {
            if (!str_starts_with((string) $event, 'evolution.')) {
                continue;
            }
            foreach ($eventListeners as $listener) {
                $file = self::fileOf($listener);
                if ($file !== '' && !self::isOwnFile($file)) {
                    $events[$file][substr((string) $event, 10)] = true;
                }
            }
        }

        $items = [];
        foreach ($events as $file => $names) {
            $items[] = [
                'name' => pathinfo($file, PATHINFO_FILENAME),
                'description' => implode(': ', array_filter([self::packageOf($file), implode(', ', array_keys($names))])),
                'icon' => '',
                'url' => '',
            ];
        }

        return self::sorted($items);
    }

    /**
     * The Composer name of the package a file belongs to, or its path below the site.
     */
    public static function packageOf(string $file): string
    {
        if ($file === '' || !is_file($file)) {
            return '';
        }

        $roots = array_filter([realpath(EVO_CORE_PATH), realpath(EVO_BASE_PATH)]);
        $path = (string) realpath($file);
        for ($dir = dirname($path), $level = 0; $level < 8 && !in_array($dir, $roots, true) && dirname($dir) !== $dir; $level++) {
            if (is_file($dir . '/composer.json')) {
                $name = json_decode((string) file_get_contents($dir . '/composer.json'), true)['name'] ?? null;
                if (is_string($name) && $name !== '') {
                    return $name;
                }
            }
            $dir = dirname($dir);
        }

        foreach ($roots as $root) {
            if (str_starts_with($path, $root . DIRECTORY_SEPARATOR)) {
                return strtr(substr($path, strlen($root) + 1), '\\', '/');
            }
        }

        return basename($path);
    }

    /**
     * @param array<string, string> $elements name => registering file
     */
    private static function registered(array $elements): Collection
    {
        $items = [];
        foreach ($elements as $name => $file) {
            if (!self::isOwnFile($file)) {
                $items[] = ['name' => (string) $name, 'description' => self::packageOf($file), 'icon' => '', 'url' => ''];
            }
        }

        return self::sorted($items);
    }

    private static function sorted(array $items): Collection
    {
        return Collection::make($items)->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();
    }

    /**
     * The core and the manager theme register helpers of their own; those are not extensions.
     */
    private static function isOwnFile(string $file): bool
    {
        $file = strtr($file, '\\', '/');

        return str_starts_with($file, strtr(EVO_CORE_PATH, '\\', '/') . 'src/')
            || str_starts_with($file, strtr(EVO_MANAGER_PATH, '\\', '/'));
    }

    /**
     * @param mixed $listener As given to Event::listen().
     */
    private static function fileOf($listener): string
    {
        try {
            if ($listener instanceof Closure) {
                return (string) (new ReflectionFunction($listener))->getFileName();
            }
            if (is_string($listener)) {
                $listener = explode('@', $listener, 2);
            }
            $class = is_array($listener) ? ($listener[0] ?? '') : $listener;

            return (string) (new ReflectionClass($class))->getFileName();
        } catch (ReflectionException) {
            return '';
        }
    }
}
