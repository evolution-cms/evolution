<?php
// Runs PipelineUserManager::login() and loginByIdWithoutPipeline() over stand-ins of the user-manager login classes,
// in a fresh process with the given constants, and reports how often each wrote the session.
// argv: <no_session:0|1|-> <manager:0|1> <package:old|fixed>
//   old:   authProcess() writes the session only without NO_SESSION (user-manager 1.0.15)
//   fixed: it writes it unless EvoSessionProxy::disabled()
[, $noSession, $manager, $package] = $argv;
if ($noSession !== '-') {
    define('NO_SESSION', (bool) $noSession);
}
define('IN_MANAGER_MODE', (bool) $manager);
define('EVO_SESSION', true);
define('IN_INSTALL_MODE', false);
define('EVO_API_MODE', true);
define('EVO_CLASS', Illuminate\Container\Container::class);
define('PACKAGE_FIXED', $package === 'fixed');

require dirname(__DIR__, 2) . '/vendor/autoload.php';
require_once dirname(__DIR__, 2) . '/functions/session_proxy.php';

// stand-ins before anything asks for the package classes, so the autoloader never loads them
$methods = '';
foreach ((new ReflectionClass(EvolutionCMS\Interfaces\UserManagerInterface::class))->getMethods() as $method) {
    $parameters = array_map(static fn (ReflectionParameter $p) => ($p->hasType() ? $p->getType() . ' ' : '')
        . ($p->isVariadic() ? '...' : '') . '$' . $p->getName()
        . ($p->isDefaultValueAvailable() ? ' = ' . var_export($p->getDefaultValue(), true) : ''), $method->getParameters());
    $methods .= 'public function ' . $method->getName() . '(' . implode(', ', $parameters) . ')'
        . ($method->hasReturnType() ? ': ' . $method->getReturnType() : '') . ' { throw new \\LogicException(); }';
}
eval('namespace EvolutionCMS\UserManager\Services; class UserManager { ' . $methods . ' }');
eval(<<<'PHP'
namespace EvolutionCMS\UserManager\Services\Users;
class UserLogin
{
    public static array $writes = [];
    protected $user;
    protected $context = 'mgr';
    protected $userData;
    public function __construct($userData, $events = true, $cache = true) { $this->userData = $userData; $this->user = new \EvolutionCMS\Models\User(); }
    public function process() { $this->authProcess(); return $this->user; }
    public function authProcess()
    {
        $skips = PACKAGE_FIXED ? \EvoSessionProxy::disabled() : defined('NO_SESSION');
        if (!$skips) {
            $this->writeSession();
        }
    }
    public function writeSession() { self::$writes[] = static::class; }
    protected function regenerateSessionId(): string { return 'id'; }
}
class UserLoginById extends UserLogin {}
PHP);

$app = new Illuminate\Container\Container();
$app->instance('config', new Illuminate\Config\Repository(['cms' => ['auth' => ['pipeline' => []]]]));
$app->instance(EvolutionCMS\Auth\TwoFactor::class, new class {
    public function gate(...$arguments): void {}
});
Illuminate\Container\Container::setInstance($app);
$GLOBALS['evo'] = $app;

use EvolutionCMS\UserManager\Services\Users\UserLogin;

$manager = new EvolutionCMS\Auth\PipelineUserManager(new EvolutionCMS\Auth\LoginPipeline($app));
$result = [];
foreach (['login' => fn () => $manager->login(['username' => 'u']), 'byId' => fn () => $manager->loginByIdWithoutPipeline(['id' => 1])] as $door => $run) {
    UserLogin::$writes = [];
    $run();
    $result[$door] = count(UserLogin::$writes);
}

echo json_encode($result);
