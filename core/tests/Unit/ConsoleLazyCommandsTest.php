<?php

/*
 * Laravel does not build a command that carries its name in #[AsCommand], it notes the name down. Nothing
 * in the console picked these names up, so such a command of a package did not exist in artisan.
 */

/**
 * @param list<string> $commands classes of the worker, as a provider hands them to $this->commands()
 * @param string ...$run commands to run before "artisan list"
 */
function consoleWithCommands(array $commands, string ...$run): array
{
    $out = evoRunPhp(dirname(__DIR__) . '/Mocks/console_lazy_commands_worker.php', [base64_encode(json_encode($commands)), ...$run], $status, false);
    $result = json_decode($out, true);
    expect($result)->toBeArray("worker output: $out");

    return $result;
}

test('a command named by #[AsCommand] is listed without being built, and runs', function (string $command) {
    $result = consoleWithCommands([$command]);
    expect($result['commands'])->toBe(['lazy:hello' => 'Says hello'])
        ->and($result['built'])->toBe(0)
        ->and(consoleWithCommands([$command], 'lazy:hello')['run']['lazy:hello'])->toBe([0, 'hello from the attribute']);
})->with(['by its class' => 'LazyCommand', 'as an object' => 'new LazyCommand']);

test('a command that is already there keeps its name', function (array $commands) {
    $result = consoleWithCommands($commands, 'eager:hello');

    expect($result['list'])->toBe(0)
        ->and($result['eager'])->toBe('EagerCommand')
        ->and($result['run']['eager:hello'])->toBe([0, 'hello from the core']);
})->with([
    'registered first' => [['EagerCommand', 'LazyDuplicateCommand']],
    'registered last' => [['LazyDuplicateCommand', 'EagerCommand']],
    'and an alias claims it' => [['EagerCommand', 'AliasCommand']],
    'and an object goes by it' => [['EagerCommand', 'new RenamedCommand']],
]);

test('an alias does not take the name of another command of a package', function (array $commands) {
    expect(consoleWithCommands($commands, 'lazy:hello')['run']['lazy:hello'])->toBe([0, 'hello from the attribute']);
})->with([
    'registered first' => [['LazyCommand', 'GreedyCommand']],
    'registered last' => [['GreedyCommand', 'LazyCommand']],
]);

test('commands that cannot be built or have no usable name do not touch the others', function () {
    $commands = ['BrokenCommand', 'MissingDriverCommand', 'NoNameCommand', 'InvalidAliasCommand', 'AskingCommand', 'LazyCommand', 'AliasCommand'];
    $result = consoleWithCommands($commands, 'broken:hello', 'driver:hello', 'lazy:hello');

    expect($result['list'])->toBe(0)
        ->and($result['json'])->toBe(0)
        ->and(array_keys($result['commands']))->toBe(['asking:hello', 'broken:hello', 'driver:hello', 'lazy:hello', 'pkg:hello'])
        ->and($result['run']['broken:hello'][1])->toContain('NoSuchService')
        ->and($result['run']['driver:hello'][1])->toContain('MissingDriver')
        ->and($result['run']['lazy:hello'][0])->toBe(0);
});

test('hidden and disabled commands stay so', function () {
    $result = consoleWithCommands(['HiddenCommand', 'SecondHiddenCommand', 'DisabledCommand', 'LazyCommand'], 'disabled:hello');

    expect(array_keys($result['commands']))->toBe(['lazy:hello'])
        ->and($result['run']['disabled:hello'][0])->toContain('NotFoundException');
});

test('the command loader of a package keeps working and is not asked to build anything early', function () {
    $result = consoleWithCommands(['LazyCommand', 'AliasCommand'], 'loader:hello', 'lazy:hello');

    expect($result['run'])->toBe(['loader:hello' => [7, ''], 'lazy:hello' => [0, 'hello from the attribute']]);
});

test('a command resolved after the start is left to the loader of Laravel', function () {
    expect(consoleWithCommands([], 'late:hello')['run']['late:hello'][0])->toBe(5);
});
