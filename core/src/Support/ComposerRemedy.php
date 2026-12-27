<?php namespace EvolutionCMS\Support;

use EvolutionCMS\Services\CustomComposerPackages;

/**
 * What an administrator may allow so that a package Composer refused can be installed after all.
 *
 * Two refusals have such a way out: the package conflicts with one the site requires in
 * core/custom/composer.json (a renamed package, say), which has to go first, and a package it needs
 * is locked at another version, which Composer moves only with --with-all-dependencies.
 * package:installrequire works the remedy out with dry runs, the task keeps it in its result, and the
 * manager offers it. Nothing is applied without that consent.
 *
 * A site update has a third one: the custom packages cannot all come back at the versions the site ran, or
 * would move a package the release ships. make:site hands over the list, and consent covers that list only.
 *
 * @since 3.5.14
 */
final class ComposerRemedy
{
    /** error_code of a system task that waits for this consent. */
    public const ERROR_CODE = 'COMPOSER_CONSENT_REQUIRED';

    /** Starts the line on which package:installrequire hands the remedy to the task. */
    private const MARKER = '[composer-remedy] ';

    /**
     * Whether Composer could not resolve the requirements, as opposed to failing at anything else.
     */
    public static function unresolvable(string $output): bool
    {
        return str_contains($output, 'could not be resolved to an installable set of packages');
    }

    /**
     * Whether Composer itself asks for --with-all-dependencies.
     */
    public static function asksForAllDependencies(string $output): bool
    {
        return preg_match('~Use the option --with-all-dependencies\b~', $output) === 1;
    }

    /**
     * Packages Composer names as excluding each other.
     *
     * @param string $output Output of the refused "composer update".
     * @return list<string> Lower case names, both sides of every conflict.
     */
    public static function conflictingPackages(string $output): array
    {
        $name = '[a-z0-9][a-z0-9_.-]*/[a-z0-9][a-z0-9_.-]*';
        $packages = [];

        // "- a/new 0.2.1 conflicts with a/old *."
        preg_match_all('~^\s*-\s*(' . $name . ')\s.*?\bconflicts with (' . $name . ')~mi', $output, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            array_push($packages, $match[1], $match[2]);
        }

        // "- a/new[0.2.1] cannot be installed as that would require removing a/old[0.1.0]. a/new replaces a/old and thus cannot coexist with it."
        // "- Only one of these can be installed: a/old[0.1.0], a/new[0.2.1]. a/new replaces a/old and thus cannot coexist with it."
        preg_match_all('~^\s*-\s*(.*\breplaces?\b.*\band thus cannot coexist\b.*)$~mi', $output, $lines);
        foreach ($lines[1] as $line) {
            preg_match_all('~(' . $name . ')\[~i', $line, $names);
            array_push($packages, ...$names[1]);
        }

        return array_values(array_unique(array_map('strtolower', $packages)));
    }

    /**
     * A remedy with nothing in it but what may be applied, null when that is nothing.
     *
     * @param mixed $remedy
     * @return array{replace: list<string>, all_dependencies: bool, changes: list<array{name: string, op: string, from: string, to: string}>}|null
     */
    public static function normalize(mixed $remedy): ?array
    {
        if (!is_array($remedy)) {
            return null;
        }

        $replace = [];
        foreach ((array) ($remedy['replace'] ?? []) as $package) {
            // A name a diagnostics redactor changed is no longer the one that was offered.
            if (!is_string($package) || !CustomComposerPackages::isPackageName($package)) {
                return null;
            }
            $replace[] = strtolower($package);
        }

        $changes = [];
        foreach ((array) ($remedy['changes'] ?? []) as $change) {
            if (is_array($change) && is_string($change['name'] ?? null)) {
                $changes[] = [
                    'name' => $change['name'],
                    'op' => (string) ($change['op'] ?? ''),
                    'from' => (string) ($change['from'] ?? ''),
                    'to' => (string) ($change['to'] ?? ''),
                ];
            }
        }

        $allDependencies = ($remedy['all_dependencies'] ?? false) === true;
        if ($replace === [] && !$allDependencies) {
            return null;
        }

        return ['replace' => array_values(array_unique($replace)), 'all_dependencies' => $allDependencies, 'changes' => $changes];
    }

    /**
     * The remedy of a site update that would change installed packages.
     *
     * @param list<string> $changes From CustomComposerPackages::plan().
     * @return array{changes: list<string>, changes_key: string}
     */
    public static function forSiteUpdate(array $changes): array
    {
        return ['changes' => array_values($changes), 'changes_key' => CustomComposerPackages::changesKey($changes)];
    }

    /**
     * The remedy of a site update as its task stored it, null when it offers nothing.
     *
     * A list that no longer matches its key was changed on the way, by a diagnostics redactor say: nobody can
     * consent to a line they cannot read.
     *
     * @param mixed $remedy
     * @return array{changes: list<string>, changes_key: string}|null
     */
    public static function normalizeSiteUpdate(mixed $remedy): ?array
    {
        $key = is_array($remedy) ? ($remedy['changes_key'] ?? null) : null;
        $changes = is_array($remedy) ? array_values(array_filter((array) ($remedy['changes'] ?? []), 'is_string')) : [];
        if ($changes === [] || !is_string($key) || !hash_equals(CustomComposerPackages::changesKey($changes), $key)) {
            return null;
        }

        return ['changes' => $changes, 'changes_key' => $key];
    }

    /**
     * Whether a line of output is the one encode() wrote.
     */
    public static function isEncoded(string $line): bool
    {
        return str_starts_with($line, self::MARKER);
    }

    /**
     * The line package:installrequire or make:site prints for the task.
     */
    public static function encode(array $remedy): string
    {
        return self::MARKER . json_encode($remedy, JSON_UNESCAPED_SLASHES);
    }

    /**
     * Take the remedy out of the output of package:installrequire or make:site.
     *
     * @param string $output
     * @return array{0: string, 1: array|null} The output without that line, and the remedy.
     */
    public static function extract(string $output): array
    {
        $remedy = null;
        $output = (string) preg_replace_callback(
            '~^' . preg_quote(self::MARKER, '~') . '(\{.*\})\s*$\R?~m',
            static function (array $match) use (&$remedy): string {
                $decoded = json_decode($match[1], true);
                $remedy = self::normalize($decoded) ?? self::normalizeSiteUpdate($decoded);

                return '';
            },
            $output
        );

        return [trim($output), $remedy];
    }

    /**
     * One English sentence for the console, the task record and the event log.
     */
    public static function message(array $remedy, string $package): string
    {
        $needs = [];
        if ($remedy['replace'] !== []) {
            $needs[] = 'removing ' . implode(', ', $remedy['replace']) . ', which it conflicts with';
        }
        if ($remedy['all_dependencies']) {
            $needs[] = 'changing locked packages (--with-all-dependencies)';
        }

        return $package . ' was not installed. It needs ' . implode(' and ', $needs) . '.';
    }
}
