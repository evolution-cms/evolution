<?php

use EvolutionCMS\Auth\TwoFactor as TwoFactorService;
use EvolutionCMS\Controllers\Users\LogInOut;
use EvolutionCMS\Controllers\Users\TwoFactor;
use EvolutionCMS\Exceptions\ServiceActionException;
use EvolutionCMS\Models\User;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;
use Tests\Mocks\CacheRefreshHarness;

/*
| OnManagerLoginFailed: what a refused manager login tells its listeners. The exit() paths of
| LogInOut are driven on a stand; here the parameters and the second-factor step.
*/

class LoginFailedTwoFactorProbe extends TwoFactor
{
    public static ?TwoFactorService $fake = null;

    protected static function service(): TwoFactorService
    {
        return self::$fake;
    }

    public static function run(string $context): ?array
    {
        return static::complete(self::$fake, $context);
    }
}

beforeEach(function () {
    // evo() reads the global set below; the constant only has to exist
    defined('EVO_CLASS') || define('EVO_CLASS', CacheRefreshHarness::class);
    defined('IN_MANAGER_MODE') || define('IN_MANAGER_MODE', false);
    defined('IN_INSTALL_MODE') || define('IN_INSTALL_MODE', false);
    defined('EVO_API_MODE') || define('EVO_API_MODE', true);
    $this->server = $_SERVER;
    $this->post = $_POST;
    global $evo;
    $this->evo = $evo;
    $this->events = [];
    $events = &$this->events;
    $evo = new class($events) {
        public function __construct(private array &$events)
        {
        }

        public function invokeEvent($name, $params = [])
        {
            $this->events[] = [$name, $params];

            return false;
        }
    };
});

afterEach(function () {
    $_SERVER = $this->server;
    $_POST = $this->post;
    global $evo;
    $evo = $this->evo;
    LoginFailedTwoFactorProbe::$fake = null;
    Mockery::close();
});

it('tells only the login name, the reason and the client address', function () {
    $_SERVER['REMOTE_ADDR'] = '203.0.113.7';
    $_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.1';
    $_POST = ['username' => 'admin', 'password' => 'secret', 'captcha_code' => '1234', 'two_factor_code' => '123456'];

    LogInOut::reportFailure(LogInOut::FAILED_REFUSED, $_POST['username']);

    expect($this->events)->toBe([['OnManagerLoginFailed', ['username' => 'admin', 'reason' => 'refused', 'ip' => '203.0.113.7']]]);
});

it('keeps a posted login name to a trimmed scalar of the column length', function ($posted, string $expected) {
    $_SERVER['REMOTE_ADDR'] = '203.0.113.7';

    expect(LogInOut::failureParameters(LogInOut::FAILED_INVALID, $posted)['username'])->toBe($expected);
})->with([
    'padded' => ['  admin ', 'admin'],
    'array' => [['admin'], ''],
    'null' => [null, ''],
    'long' => [str_repeat('я', 300), str_repeat('я', 255)],
]);

it('has no address without REMOTE_ADDR', function () {
    unset($_SERVER['REMOTE_ADDR']);

    expect(LogInOut::failureParameters(LogInOut::FAILED_CAPTCHA, 'admin')['ip'])->toBe('');
});

describe('second factor', function () {
    beforeEach(function () {
        $capsule = CacheRefreshHarness::boot();
        $capsule->getConnection()->getSchemaBuilder()->create('users', function (Blueprint $t) {
            $t->increments('id');
            $t->string('username')->default('');
        });
        $capsule->table('users')->insert(['id' => 7, 'username' => 'editor']);
        $_SERVER['REMOTE_ADDR'] = '203.0.113.7';
    });

    afterEach(function () {
        Capsule::connection()->disconnect();
    });

    function loginFailedService(?array $pending, ?Throwable $failure): TwoFactorService
    {
        $service = Mockery::mock(TwoFactorService::class);
        $service->shouldReceive('pending')->andReturn($pending);
        $complete = $service->shouldReceive('complete');
        $failure === null ? $complete->andReturn(['user' => new User(), 'stage' => 'login', 'codes' => []]) : $complete->andThrow($failure);

        return LoginFailedTwoFactorProbe::$fake = $service;
    }

    it('reports a wrong code of a manager login and passes the refusal on', function () {
        loginFailedService(['user' => 7], new ServiceActionException('Wrong code'));

        expect(fn () => LoginFailedTwoFactorProbe::run('mgr'))->toThrow(ServiceActionException::class, 'Wrong code')
            ->and($this->events)->toBe([['OnManagerLoginFailed', ['username' => 'editor', 'reason' => 'two_factor', 'ip' => '203.0.113.7']]]);
    });

    it('reports nothing for a right code, a website login or an expired attempt', function (string $context, ?array $pending, ?Throwable $failure) {
        loginFailedService($pending, $failure);

        try {
            LoginFailedTwoFactorProbe::run($context);
        } catch (ServiceActionException) {
        }

        expect($this->events)->toBe([]);
    })->with([
        'right code' => ['mgr', ['user' => 7], null],
        'website' => ['web', ['user' => 7], new ServiceActionException('Wrong code')],
        'expired' => ['mgr', null, new ServiceActionException('Expired')],
    ]);
});
