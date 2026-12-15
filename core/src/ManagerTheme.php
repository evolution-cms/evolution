<?php namespace EvolutionCMS;

use EvolutionCMS\Controllers\UserRoles\Permission;
use EvolutionCMS\Controllers\UserRoles\PermissionsGroups;
use EvolutionCMS\Controllers\UserRoles\RoleManagment;
use EvolutionCMS\Controllers\UserRoles\UserRole;
use EvolutionCMS\Controllers\Users\ChangePassword;
use EvolutionCMS\Exceptions\ServiceValidationException;
use EvolutionCMS\Interfaces\ManagerThemeInterface;
use EvolutionCMS\Interfaces\CoreInterface;
use EvolutionCMS\Models\UserAttribute;
use EvolutionCMS\Support\Formatter\CSSMinify;
use EvolutionCMS\Support\ManagerLanguage;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use View;

class ManagerTheme implements ManagerThemeInterface
{
    public const CSS_BUNDLE = 'css/styles.min.css';
    public const EVENT_CSS_BUNDLE = 'css/styles.event.min.css';

    /**
     * @var CoreInterface
     */
    protected $core;

    /**
     * @var string
     */
    protected $theme;
    protected $namespace = 'manager';
    protected $lang = 'en';
    protected $langName = ManagerLanguage::DEFAULT;
    protected $textDir;
    protected $lexicon = [];
    protected $charset = 'UTF-8';
    protected $style = [];

    protected $actions = [
        /** frame management - show the requested frame */
        1 => Controllers\Frame::class,
        /** show the homepage */
        2 => null,
        /** document data */
        3 => null,
        /** content management */
        85 => null,
        27 => null,
        4 => null,
        5 => null,
        6 => null,
        63 => null,
        51 => Controllers\MoveDocument::class,
        52 => Controllers\MoveDocument::class,
        61 => null,
        62 => null,
        56 => null,
        /** show the wait page - gives the tree time to refresh (hopefully) */
        7 => null,
        /** let the user log out */
        8 => Controllers\Users\LogInOut::class,
        0 => Controllers\Users\LogInOut::class,
        /** user management */
        87 => null,
        88 => null,
        89 => Controllers\Users\EditOrNewUser::class,
        90 => Controllers\Users\DeleteUser::class,
        32 => null,
        28 => Controllers\Password::class,
        34 => ChangePassword::class,
        /** role management */
        38 => UserRole::class,
        35 => UserRole::class,
        36 => UserRole::class,
        135 => Permission::class,
        136 => PermissionsGroups::class,
        /** category management */
        120 => null,
        121 => null,
        /** template management */
        16 => Controllers\Template::class,
        19 => Controllers\Template::class,
        20 => null,
        21 => null,
        96 => null,
        117 => null,
        /** snippet management */
        22 => Controllers\Snippet::class,
        23 => Controllers\Snippet::class,
        24 => null,
        25 => null,
        98 => null,
        /** htmlsnippet management */
        78 => Controllers\Chunk::class,
        77 => Controllers\Chunk::class,
        79 => null,
        80 => null,
        97 => null,
        /** @deprecated show the credits page */
        18 => Controllers\Help::class,
        /** empty cache & synchronisation */
        26 => Controllers\RefreshSite::class,
        /** Module management */
        106 => Controllers\Modules::class,
        107 => null,
        108 => null,
        109 => null,
        110 => null,
        111 => null,
        112 => null,
        113 => null,
        /** plugin management */
        100 => Controllers\PluginPriority::class,
        101 => Controllers\Plugin::class,
        102 => Controllers\Plugin::class,
        103 => null,
        104 => null,
        105 => null,
        119 => null,
        /** view phpinfo */
        200 => Controllers\Phpinfo::class,
        /** send a test mail message */
        201 => Controllers\MailTest::class,
        /** two-factor authentication of one's own account */
        202 => Controllers\Users\TwoFactor::class,
        /** order of the manager menu */
        203 => Controllers\MenuOrder::class,
        /** @deprecated errorpage */
        29 => Controllers\EventLog::class,
        /** file manager */
        31 => null,
        /** access permissions */
        91 => Controllers\WebAccessPermissions::class,
        /** access groups processor */
        92 => null,
        /** settings editor */
        17 => Controllers\SystemSettings::class,
        118 => null,
        /** save settings */
        30 => null,
        /** system information */
        53 => Controllers\SystemInfo::class,
        /** optimise table */
        54 => null,
        /** view logging */
        13 => null,
        /** empty logs */
        55 => null,
        /** calls test page    */
        999 => null,
        /** Empty recycle bin */
        64 => null,
        /** Remove locks */
        67 => null,
        /** Site schedule */
        70 => Controllers\SiteSchedule::class,
        /** Search */
        71 => Controllers\Search::class,
        /** @deprecated About */
        59 => Controllers\Help::class,
        /** Add weblink */
        72 => null,
        /** User management */
        99 => null,
        86 => RoleManagment::class,
        /** template/ snippet management */
        76 => Controllers\Resources::class,
        /** Resource Selector  */
        84 => null,
        /** Backup Manager */
        93 => null,
        /** Duplicate Document */
        94 => null,
        /** Update Tree for Closure Table */
        95 => Controllers\UpdateTree::class,
        /** Help */
        9 => Controllers\Help::class,
        /** Template Variables - Based on Apodigm's Docvars */
        300 => Controllers\Tmplvar::class,
        301 => Controllers\Tmplvar::class,
        302 => null,
        303 => null,
        304 => null,
        305 => Controllers\TmplvarRank::class,
        /** Event viewer: show event message log */
        114 => Controllers\EventLog::class,
        115 => Controllers\EventLogDetails::class,
        116 => null,
        501 => null
    ];

    public function __construct(CoreInterface $core, string $theme)
    {
        $this->core = $core;

        $this->getCore()['view']->addNamespace('manager', EVO_MANAGER_PATH . '/media/style/' . $theme . '/views/');
        $this->getCore()['view']->addNamespace('manager', EVO_MANAGER_PATH . '/views/');

        $this->theme = $theme;

        $this->loadLang(
            $this->getCore()->getConfig('manager_language')
        );
        if (IN_INSTALL_MODE === false)
            $this->loadStyle();

        if ($this->getCore()->getConfig('mgr_jquery_path', '') === '') {
            $this->getCore()->setConfig('mgr_jquery_path', 'media/script/jquery/jquery.min.js');
        }
        if ($this->getCore()->getConfig('mgr_date_picker_path', '') === '') {
            $this->getCore()->setConfig('mgr_date_picker_path', 'media/calendar/datepicker.inc.php');
        }
    }

    /**
     * Re-read the lexicon for another language.
     *
     * The theme is built while the configuration still only holds the system settings,
     * so the core calls this once the per-user manager_language has been merged in.
     *
     * @param string $lang
     * @return string
     */
    public function reloadLang(string $lang): string
    {
        return $this->loadLang($lang);
    }

    protected function loadLang($lang = ManagerLanguage::DEFAULT)
    {
        $_lang = [];
        $modx_lang_attribute = $this->getLang();
        $modx_manager_charset = $this->getCharset();
        $modx_textdir = $this->getTextDir();

        include EVO_CORE_PATH . 'lang/en/global.php';

        // English stays underneath, so a key the locale lacks shows in English. No stat on the
        // way: only a deleted locale, whose include fails, falls back to English.
        $loaded = $lang === ManagerLanguage::DEFAULT;
        if (!$loaded && ManagerLanguage::isName($lang)) {
            $loaded = @include EVO_CORE_PATH . 'lang/' . $lang . '/global.php';
        }
        if (!$loaded) {
            $lang = ManagerLanguage::DEFAULT;
        }

        foreach ($_lang as $k => $v) {
            if (strpos($v, '[+') !== false) {
                $_lang[$k] = str_replace(
                    ['[+MGR_DIR+]'],
                    [MGR_DIR],
                    $v
                );
            }
        }
        $this->lexicon = $_lang;
        $this->langName = $lang;
        $this->lang = $modx_lang_attribute;
        app()->setLocale($modx_lang_attribute);
        $this->setTextDir($modx_textdir);
        $this->setCharset($modx_manager_charset);
        $this->getCore()->setConfig('lang_code', $this->getLang());
        $this->getCore()->setConfig('manager_language', $this->getLangName());

        return $lang;
    }

    public function getTheme(): string
    {
        return $this->theme;
    }

    public function getLang(): string
    {
        return $this->lang;
    }

    public function getLangName()
    {
        return $this->langName;
    }

    public function getTextDir($notEmpty = null)
    {
        if (empty($this->textDir)) {
            return ($notEmpty === null) ? $this->textDir : '';
        }

        return ($notEmpty === null) ? $this->textDir : $notEmpty;
    }

    public function setTextDir($textDir = 'rtl')
    {
        $this->textDir = $textDir === 'rtl' ? 'rtl' : 'ltr';
    }

    public function setLexicon($key, $value = '')
    {
        return $this->lexicon[$key] = $value;
    }

    public function getLexicon($key = null, $default = '')
    {
        return $key === null ? $this->lexicon : get_by_key($this->lexicon, $key, $default);
    }

    /**
     * Return a lexicon entry as `Htmlable`, with escaped replacements.
     *
     * A number of lexicon entries ship with their own markup (`<b>`, `<br>`, help links), which is
     * why they used to be printed raw. The language files are part of the installation and are
     * therefore trusted; the values substituted into them usually are not. This method escapes
     * every replacement and marks only the resulting message as safe, so templates can use
     * `{{ }}` without either double encoding the markup or trusting the substituted data.
     *
     * @param string $key
     * @param array<string, mixed> $replace Positional (sprintf) or named (:name) replacements.
     * @param string $default
     * @return \Illuminate\Support\HtmlString
     * @since 3.5.8
     */
    public function lexiconHtml(string $key, array $replace = [], string $default = ''): \Illuminate\Support\HtmlString
    {
        $message = (string) $this->getLexicon($key, $default);

        if ($replace !== []) {
            $escaped = array_map(static fn($value) => e(is_scalar($value) ? (string) $value : ''), $replace);

            if (array_is_list($escaped)) {
                $message = vsprintf($message, $escaped);
            } else {
                foreach ($escaped as $name => $value) {
                    $message = str_replace([':' . $name, '[+' . $name . '+]'], $value, $message);
                }
            }
        }

        return new \Illuminate\Support\HtmlString($message);
    }

    public function getCharset()
    {
        return $this->charset;
    }

    public function setCharset($charset)
    {
        $this->charset = $charset;
    }

    public function getViewName($name)
    {
        return $this->namespace . '::' . $name;
    }

    /**
     * @deprecated
     */
    protected function loadStyle()
    {
        $_style = [];
        $modx = $this->core;
        $_lang = $this->getLexicon();
        include_once $this->getThemeDir(true) . 'style.php';
        $this->style = $_style;
    }

    /**
     * Opt-in Evo UI views share the established shell/assets until each screen
     * is migrated. The logical theme name and its view overrides stay separate.
     */
    public static function resolveAssetTheme(string $theme): string
    {
        return $theme === 'evo-ui' ? 'default' : $theme;
    }

    /**
     * @param bool $full
     * Shared asset directory, not the logical theme's view directory.
     * @return string
     */
    public function getThemeDir($full = true): string
    {
        return ($full ? EVO_MANAGER_PATH : '') . 'media/style/' . self::resolveAssetTheme($this->getTheme()) . '/';
    }

    public function getThemeUrl(): string
    {
        return EVO_MANAGER_URL . $this->getThemeDir(false);
    }

    /**
     * @deprecated
     */
    public function getStyle($key = null)
    {
        return $key === null ? $this->style : get_by_key($this->style, $key, '');
    }

    /**
     * Return a theme style entry as `Htmlable`.
     *
     * Several style entries - the action button blocks and the icons - are markup authored by the
     * theme itself. Returning them as Htmlable lets templates print them with `{{ }}`: Blade
     * leaves Htmlable untouched, so nothing is encoded twice and the raw `{!! !!}` output is no
     * longer needed for theme-owned markup.
     *
     * @param string $key
     * @return \Illuminate\Support\HtmlString
     * @since 3.5.8
     */
    public function styleHtml(string $key): \Illuminate\Support\HtmlString
    {
        $value = get_by_key($this->style, $key, '');

        return new \Illuminate\Support\HtmlString(is_scalar($value) ? (string) $value : '');
    }

    public function view($name, array $params = [])
    {
        return View::make(
            $this->getViewName($name),
            $this->getViewAttributes($params)
        );
    }

    public function getViewAttributes(array $params = [])
    {
        $baseParams = [
            'modx' => $this->getCore(),
            'modx_lang_attribute' => $this->getLang(),
            'modx_manager_charset' => $this->getCharset(),
            'manager_theme' => $this->getTheme(),
            'modx_textdir' => $this->getTextDir(),
            'manager_language' => $this->getLangName(),
            '_lang' => $this->getLexicon(),
            '_style' => $this->getStyle()
        ];

        return array_merge($baseParams, $params);
    }

    public function getFileProcessor($filepath, $theme = null)
    {
        if ($theme === null) {
            $theme = $this->getTheme();
        }

        if (is_file(EVO_MANAGER_PATH . '/media/style/' . $theme . '/' . $filepath)) {
            $element = EVO_MANAGER_PATH . '/media/style/' . $theme . '/' . $filepath;
        } else {
            $element = EVO_MANAGER_PATH . ltrim($filepath, '/');
        }

        return $element;
    }

    public function findController($action)
    {
        if (is_null($action)) {
            return null;
        }
        $actionController = get_by_key($this->actions, $action);
        return is_null($actionController) ? $action : $actionController;
    }

    public function setRequest()
    {
        $request = Request::createFromGlobals();
        $this->core->instance(Request::class, $request);
        $this->core->alias(Request::class, 'request');

        return $request;
    }

    public function handleRoute()
    {
        $evo = $this->getCore();
        $request = $this->setRequest();

        $middleware = config('app.middleware.mgr', []);
        $evo->router->middlewareGroup('mgr', $middleware);

        $aliases = config('app.middleware.aliases', []);

        foreach ($aliases as $key => $class) {
            $evo->router->aliasMiddleware($key, $class);
        }

        Route::middleware('mgr')
            ->namespace('\\EvolutionCMS\\Controllers')
            ->group(EVO_MANAGER_PATH . '/routes.php');

        $routes = $evo->router->getRoutes();
        $routes->refreshNameLookups();
        $routes->refreshActionLookups();

        $response = $this->dispatchRoute($evo->router, $request);
        $response->send();

        // Bookkeeping writes go out after the client has its page; Tracy still has its bar to append, so it stays attached.
        Services\ManagerActivity::instance()->flush(!\Tracy\Debugger::isEnabled());
    }

    /**
     * The server hands every missing path below the manager to manager/index.php, so a request no
     * route takes is the client's mistake: left to the error handler it would be a 500 and an
     * event log entry. The body stays fixed: the exception's message quotes the requested path.
     */
    protected function dispatchRoute(Router $router, Request $request): Response
    {
        try {
            return $router->dispatch($request);
        } catch (HttpResponseException $exception) {
            return $exception->getResponse();
        } catch (HttpExceptionInterface $exception) {
            if ($exception->getStatusCode() === 404) {
                // told, not asked: anyone may request any path, so the fixed answer stays whatever listeners do
                $this->getCore()->invokeEvent('OnManagerPageNotFound', [
                    'request_uri' => explode('?', $request->getRequestUri(), 2)[0],
                    'request_method' => $request->getMethod(),
                    // the client address itself, not a forwarded header
                    'ip' => (string) $request->server('REMOTE_ADDR', ''),
                ]);
            }

            return Support\HttpExceptionResponse::make($exception);
        }
    }

    public function handle($action, array $data = [])
    {
        $this->saveAction($action);

        $this->getCore()->invokeEvent('OnManagerPageInit', compact('action'));

        $controllerName = $this->findController($action);

        if (\is_int($controllerName)) {
            $out = $this->view('page.' . $action)->render();
        } elseif (class_exists($controllerName) &&
            \in_array(Interfaces\ManagerTheme\PageControllerInterface::class, class_implements($controllerName), true)
        ) {
            /** @var Interfaces\ManagerTheme\PageControllerInterface $controller */
            $controller = new $controllerName($this, $data);
            $controller->setIndex($action);
            if (!$controller->canView()) {
                $this->alertAndQuit('error_no_privileges');
            } elseif (($out = $controller->checkLocked()) !== null) {
                $this->alertAndQuit($out, false);
            } elseif ($controller->process()) {
                $out = $controller->render();
            } else {
                $out = '';
            }
        } else {
            $action = 0;
            $out = $this->view('page.' . $action)->render();
        }

        /********************************************************************/
        // log action, unless it's a frame request
        if ($action > 0 && \in_array($action, [1, 2, 7], true) === false) {
            // $_SESSION['itemname'] is dropped below, so it is captured for the deferred write
            $itemName = (string) ($_SESSION['itemname'] ?? '');
            Services\ManagerActivity::instance()->defer(static function () use ($itemName): void {
                (new Legacy\LogHandler)->initAndWriteLog('', '', '', '', '', $itemName);
            });
        }
        /********************************************************************/

        unset($_SESSION['itemname'], $_SESSION['itemaction']); // clear this, because it's only set for logging purposes

        return $out;
    }

    public function getItemId()
    {
        $out = isset($_REQUEST['id']) ? (int)$_REQUEST['id'] : 0;
        if ($out <= 0) {
            $out = null;
        }

        return $out;
    }

    public function getActionId()
{
    // OK, let's retrieve the action directive from the request
    // NOTE: Do NOT use filter_input() here.
    // In embedded PHP (iOS), filter_input() may not see values
    // injected into $_GET / $_POST by prelude code.

    $options = [
        'options' => [
            'min_range' => 1,
            'max_range' => 2000,
        ],
    ];

    if (isset($_GET['a']) && isset($_POST['a'])) {
        $this->alertAndQuit('error_double_action');
    }

    if (isset($_GET['a'])) {
        $value = $_GET['a'];
    } elseif (isset($_POST['a'])) {
        $value = $_POST['a'];
    } else {
        return null;
    }

    $action = filter_var($value, FILTER_VALIDATE_INT, $options);

    return ($action === false) ? 0 : (int)$action;
}

    public function isAuthManager()
    {
        $out = null;

        if (isset($_SESSION['mgrValidated']) && $_SESSION['usertype'] !== 'manager') {
            @session_destroy();
        }

        $installProcFile = $this->getInstallProcFile();

        if (is_file($installProcFile)) {
            include_once($installProcFile);
            if (isset($installStartTime)) {
                if ((time() - $installStartTime) > 5 * 60) { // if install flag older than 5 minutes, discard
                    unset($installStartTime);
                    @ chmod($installProcFile, 0755);
                    unlink($installProcFile);
                } else {
                    if ($_SERVER['REQUEST_METHOD'] != 'POST') {
                        if (isset($_COOKIE[session_name()])) {
                            session_unset();
                            @session_destroy();
                        }
                    }
                }
            }
        }

        $this->endSessionFromBeforeInstall();

        return isset($_SESSION['mgrValidated']);
    }

    /**
     * A manager signed in before the last install or update signs in again.
     */
    protected function endSessionFromBeforeInstall(): void
    {
        $createdKey = 'evo.session.created.time';
        $installTime = $this->getInstallTime();
        $createdAt = $_SESSION[$createdKey] ?? null;
        if ($createdAt === null || $createdAt >= $installTime) {
            return;
        }

        if (!isset($_SESSION['mgrValidated'])) {
            // The login keeps the data of a guest's session, this time included. The install time
            // may be ahead of this server's clock.
            $_SESSION[$createdKey] = max(time(), $installTime);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            // Emptied, not destroyed: with EVO_SESSION the Laravel store holds the session.
            $_SESSION = [];
            // The login form this request gets now tells why; a redirect would lose its status to the response.
            $_GET['installGoingOn'] = 2;
        }
    }

    protected function getInstallTime(): int
    {
        return defined('EVO_INSTALL_TIME') ? (int)EVO_INSTALL_TIME : 0;
    }

    /**
     * Path to the install flag file generated by the installer.
     *
     * @return string
     */
    protected function getInstallProcFile(): string
    {
        return EVO_BASE_PATH . 'assets/cache/installProc.inc.php';
    }

    public function hasManagerAccess()
    {
        // check if user is allowed to access manager interface
        return $this->getCore()->hasPermission('access_permissions', 'mgr') === 1;
    }

    public function getManagerStartupPageId()
    {
        $homeId = (int)$this->getCore()->getConfig('manager_login_startup');
        if ($homeId <= 0) {
            $homeId = $this->getCore()->getConfig('site_start');
        }

        return $homeId;
    }

    public function renderAccessPage(): string
    {
        $plh = [];

        $plh['login_form_position_class'] = 'loginbox-' . $this->getCore()->getConfig('login_form_position');
        $plh['login_form_style_class'] = 'loginbox-' . $this->getCore()->getConfig('login_form_style');

        return $this->makeTemplate('manager.lockout', 'manager_lockout_tpl', $plh, false);
    }

    public function getTemplate($name, $config = null)
    {
        if (!empty($config) && empty($this->getCore()->getConfig($config))) {
            $this->getCore()->setConfig($config, EVO_MANAGER_PATH . 'media/style/common/' . $name . '.tpl');
        }

        $target = $this->getCore()->getConfig($config);
        $target = str_replace('[+base_path+]', EVO_BASE_PATH, $target);
        $target = $this->getCore()->mergeSettingsContent($target);

        $content = $this->getCore()->getChunk($target);
        if (empty($content)) {
            if (is_file(EVO_BASE_PATH . $target)) {
                $target = EVO_BASE_PATH . $target;
                $content = file_get_contents($target);
            } elseif (is_file($this->getThemeDir() . $name . '.tpl')) {
                $target = $this->getThemeDir() . $name . '.tpl';
                $content = file_get_contents($target);
            } elseif (is_file($this->getThemeDir() . 'templates/actions/' . $name . '.tpl')) {
                $target = $this->getThemeDir() . 'templates/actions/' . $name . '.tpl';
                $content = file_get_contents($target);
            } elseif (is_file($this->getThemeDir() . 'html/' . $name . '.html')) { // ClipperCMS compatible
                $target = $this->getThemeDir() . 'html/' . $name . '.html';
                $content = file_get_contents($target);
            } else {
                $target = EVO_MANAGER_PATH . 'media/style/common/' . $name . '.tpl';
                $content = file_get_contents($target);
            }
        }

        return $content;
    }

    public function makeTemplate($name, $config = null, array $placeholders = [], $clean = true): string
    {
        $content = $this->getTemplate($name, $config);
        // merge placeholders
        $this->getCore()->toPlaceholders(array_merge($this->getTemplatePlaceholders(), $placeholders));
        $content = $this->getCore()->mergePlaceholderContent($content);
        $content = $this->getCore()->mergeSettingsContent($content);
        $content = $this->getCore()->mergeConditionalTagsContent($content);
        $content = $this->getCore()->parseDocumentSource($content);
        $content = $this->getCore()->cleanUpMODXTags($content);
        $content = $this->getCore()->parseText($content, $this->getLexicon(), '[%', '%]');
        $content = $this->getCore()->parseText($content, $this->getStyle(), '[&', '&]');

        if ($clean) {
            $content = removeSanitizeSeed(getSanitizedValue($content));
        }

        return $content;
    }

    public function getTemplatePlaceholders(): array
    {
        $plh = [
            'evo_charset' => $this->getCharset(),
            'favicon' => (file_exists(EVO_BASE_PATH . 'favicon.ico') ? EVO_SITE_URL : $this->getThemeUrl() . 'images/') . 'favicon.ico',
            'homeurl' => $this->getCore()->makeUrl($this->getManagerStartupPageId()),
            // Logout is CSRF-verified; csrf_token() throws when no session has been started.
            'logouturl' => EVO_MANAGER_URL . 'index.php?a=8' . (isset($_SESSION) ? '&_token=' . rawurlencode(csrf_token()) : ''),
            'year' => date('Y'),
            'theme' => $this->getTheme(),
            'manager_theme_url' => $this->getThemeUrl(),
            'manager_theme_style' => $this->getThemeStyle(),
            'manager_theme_color' => $this->getThemeColor(),
            'manager_path' => MGR_DIR,
            'site_name_text' => e((string)$this->getCore()->getConfig('site_name')),
            'site_name_attr' => htmlspecialchars((string)$this->getCore()->getConfig('site_name'), ENT_QUOTES, $this->getCharset()),
        ];

        // set login logo image
        $logo = $this->getCore()->getConfig('login_logo', '');
        if ($logo !== '') {
            if (substr($logo, 0, 4) === "http") {
                $plh['login_logo'] = $logo;
            } else {
                $plh['login_logo'] = EVO_SITE_URL . $logo;
            }
        } else {
            $plh['login_logo'] = $this->getThemeUrl() . 'images/login/default/login-logo.png';
        }

        // set login background image
        $plh['login_bg_image_set'] = '';
        $background = $this->getCore()->getConfig('login_bg', '');
        if ($background !== '') {
            if (substr($background, 0, 4) === "http") {
                $plh['login_bg'] = $background;
            } else {
                $plh['login_bg'] = EVO_SITE_URL . $background;
            }

            $plh['login_bg'] = EVO_SITE_URL . $background;
        } else {
            $plh['login_bg'] = $this->getThemeUrl() . 'images/login/default/login-background.jpg';
            $webpBackground = $this->getThemeUrl() . 'images/login/default/login-background.webp';
            $plh['login_bg_image_set'] = 'background-image: image-set(url("' . $webpBackground . '") type("image/webp"), url("' . $plh['login_bg'] . '") type("image/jpeg")) !important;';
        }
        unset($background);

        return $plh;
    }

    public function renderLoginPage()
    {
        // a password was accepted: the second factor is next
        if (isset($_SESSION[Auth\TwoFactor::SESSION]['pending']['mgr'])) {
            $page = Controllers\Users\TwoFactor::loginPage();
            if ($page !== null) {
                return $page;
            }
        }

        $plh = [
            'remember_me' => Services\AuthServices::rememberedUsername() !== null ? 'checked="checked"' : ''
        ];

        // invoke OnManagerLoginFormPrerender event
        $evtOut = $this->getCore()->invokeEvent('OnManagerLoginFormPrerender');
        $html = is_array($evtOut) ? implode('', $evtOut) : '';
        $plh['OnManagerLoginFormPrerender'] = $html;

        if (isset($_GET['installGoingOn'])) {
            switch ((int)$_GET['installGoingOn']) {
                case 1:
                    $this->getCore()->setPlaceholder(
                        'login_message',
                        '<p><span class="fail">' . $this->getLexicon('login_cancelled_install_in_progress') . '</p>' .
                        '<p>' . $this->getLexicon('login_message') . '</p>'
                    );
                    break;
                case 2:
                    $this->getCore()->setPlaceholder(
                        'login_message',
                        '<p><span class="fail">' . $this->getLexicon('login_cancelled_site_was_updated') . '</p>' .
                        '<p>' . $this->getLexicon('login_message') . '</p>'
                    );
                    break;
            }
        }

        if ($this->getCore()->getConfig('use_captcha')) {
            $plh['login_captcha_message'] = $this->getLexicon("login_captcha_message");
            $plh['captcha_image'] = '<a href="' . EVO_MANAGER_URL . '" class="loginCaptcha"><img id="captcha_image" src="' . EVO_MANAGER_URL . 'captcha.php?rand=' . rand() . '" alt="' . $this->getLexicon('login_captcha_message') . '" /></a>';
            $plh['captcha_input'] = '<label>' . $this->getLexicon('captcha_code') . '</label><input type="text" name="captcha_code" tabindex="3" value="" />';
        }

        // login info
        $uid = preg_replace('/[^a-zA-Z0-9\-_@\.]*/', '', (string) Services\AuthServices::rememberedUsername());
        $plh['uid'] = $uid;

        // invoke OnManagerLoginFormRender event
        $evtOut = $this->getCore()->invokeEvent('OnManagerLoginFormRender');
        $html = is_array($evtOut) ? '<div id="onManagerLoginFormRender">' . implode('', $evtOut) . '</div>' : '';
        $plh['OnManagerLoginFormRender'] = $html;

        $plh['login_form_position_class'] = 'loginbox-' . $this->getCore()->getConfig('login_form_position');
        $plh['login_form_style_class'] = 'loginbox-' . $this->getCore()->getConfig('login_form_style');

        $plh['repair_password'] = $this->repairPassword($plh);

        return $this->makeTemplate('login', 'manager_login_tpl', $plh, false);
    }

    public function saveAction($action)
    {
        $flag = false;

        // save page to manager object
        $this->getCore()->getManagerApi()->action = $action;

        if ((int)$action > 1) {
            Services\ManagerActivity::instance()->setAction(
                (int)$this->getCore()->getLoginUserID('mgr'),
                (string)session_id(),
                (string)$_SESSION['mgrShortname'],
                (int)$this->getCore()->tstart,
                (int)$action,
                (int)$this->getItemId()
            );
            $flag = true;
        }

        return $flag;
    }

    public function loadValuesFromSession($data)
    {
        if ($this->getCore()->getManagerApi()->loadFormValues() === true) {
            $data = $_POST;
        }

        return $data;
    }

    /**
     * @return CoreInterface
     */
    public function getCore(): CoreInterface
    {
        return $this->core;
    }

    /**
     * @inheritdoc
     */
    /**
     * @param string $message a lexicon key, or the message itself when $lexicon is false
     * @param bool $lexicon whether $message is a key to look up
     * @param string $url where to send the user after the alert. Empty means
     *                    history.back(-1), which on a page that alerts as soon
     *                    as it is opened returns to the page that alerts - a
     *                    loop the user cannot leave. Pass a destination
     *                    whenever the alert ends the page.
     */
    public function alertAndQuit(string $message, $lexicon = true, string $url = ''): void
    {
        if ($lexicon) {
            $message = $this->getLexicon($message, $message);
        }
        $this->getCore()->webAlertAndQuit($message, $url);
    }

    public function isLoadDatePicker(): bool
    {
        $actions = [85, 27, 4, 72, 13, 11, 12, 87, 88];
        return \in_array($this->getCore()->getManagerApi()->action, $actions, true);
    }

    public function getCssFiles()
    {
        $listFile = $this->getThemeDir() . 'CSSMinify.php';
        if (!is_file($listFile)) {
            return [];
        }

        $files = include $listFile;
        if (!is_array($files)) {
            return [];
        }

        return $files;
    }

    public function css()
    {
        $stylesheets = $this->stylesheets();

        return count($stylesheets) === 1 ? $stylesheets[0] : $this->getThemeUrl() . 'style.css?v=' . $this->getCore()->getVersionData('version');
    }

    /** @return list<string> Authoritative stylesheet URLs in cascade order. */
    public function stylesheets(string $fallback = 'style.css', string $revisionSuffix = '', bool $useEvent = true): array
    {
        $revision = '?v=' . $this->getCore()->getVersionData('version') . $revisionSuffix;
        $themeUrl = $this->getThemeUrl();
        $themeDir = $this->getThemeDir();
        $minCssName = self::CSS_BUNDLE;
        if (!$useEvent && !is_file($themeDir . 'CSSMinify.php')) {
            return [$themeUrl . $fallback . $revision];
        }

        $sources = $this->getCssFiles();
        if ($useEvent && !empty($sources)) {
            $evtOut = $this->getCore()->invokeEvent('OnBeforeMinifyCss', [
                'files' => $sources,
                'source' => 'manager',
                'theme' => $this->getTheme()
            ]);
            switch (true) {
                case empty($evtOut):
                case \is_array($evtOut) && count($evtOut) === 0:
                    break;
                case \is_array($evtOut) && count($evtOut) === 1:
                    if ($evtOut[0] !== $sources) {
                        // The frame uses the manifest without the plugin event. Keep its
                        // canonical bundle separate if this header uses different sources.
                        $minCssName = self::EVENT_CSS_BUNDLE;
                    }
                    $sources = $evtOut[0];
                    break;
                default:
                    $this->getCore()->webAlertAndQuit(
                        sprintf($this->getLexicon('invalid_event_response'), 'OnBeforeMinifyManagerCss')
                    );
            }
        }

        $minCssPath = $themeDir . $minCssName;
        if (empty($sources)) {
            // No source list to compare for custom themes; preserve the legacy selection.
            return CSSMinify::isCacheCurrent($minCssPath)
                ? [$themeUrl . $minCssName . $revision . '.' . filemtime($minCssPath)]
                : [$themeUrl . $fallback . $revision];
        }

        $stale = CSSMinify::isStale($minCssPath, $sources);
        if ($stale && is_writable(dirname($minCssPath))
            && !is_link($minCssPath)
            && (!file_exists($minCssPath) || is_writable($minCssPath))
        ) {
            $stale = !(new CSSMinify($sources))->writeBundle($minCssPath);
        }

        if (!$stale) {
            return [$themeUrl . $minCssName . $revision . '.' . filemtime($minCssPath)];
        }

        // Never mix a stale bundle and individual sources. Each stylesheet retains its
        // own base URL; the browser resolves its relative assets in the original location.
        return CSSMinify::publicSourceUrls($sources, $this->stylesheetAssetRoots(), $revision)
            ?? [$themeUrl . $fallback . $revision];
    }

    /** @return array<string, string> Browser-visible filesystem roots and their public URLs. */
    protected function stylesheetAssetRoots(): array
    {
        return [
            EVO_MANAGER_PATH => EVO_MANAGER_URL,
            EVO_BASE_PATH . 'assets/' => EVO_BASE_URL . 'assets/',
        ];
    }

    public function getMainFrameHeaderHTMLBlock(): string
    {
        $evtOut = $this->getCore()->invokeEvent('OnManagerMainFrameHeaderHTMLBlock');
        return \is_array($evtOut) ? implode("\n", $evtOut) : '';
    }

    public function getThemeStyle(): string
    {
        $default = 'dark';
        $modes = ['', 'lightness', 'light', 'dark', 'darkness'];

        $cookie = (int)get_by_key($_COOKIE, 'EVO_themeMode', 0, function ($val) use ($modes) {
            return (int)$val > 0 && (int)$val <= \count($modes);
        });
        $system = $this->getCore()->getConfig('manager_theme_mode');

        if (!empty($cookie)) {
            $out = $modes[$cookie];
        } elseif (!empty($system)) {
            $out = $modes[$system];
        } else {
            $out = $default;
        }

        return $out;
    }

    public function getThemeColor(): string
    {
        $colors = [
            'light' => '#343944',
            'lightness' => '#f9f9f9',
            'dark' => '#212328',
            'darkness' => '#212328',
        ];

        return $colors[$this->getThemeStyle()] ?? '#343944';
    }

    public function repairPassword($plh)
    {
        $output = '';
        if (isset($_GET['repair_password'])) {
            return $this->makeTemplate('repair_form', 'manager_login_tpl', $plh, false);
        }
        // POST only: a link or an image on another site must not be able to send the mail,
        // and the address must not be written to access logs and browser history.
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['repair_email'])) {
            $status = (new \EvolutionCMS\Services\PasswordRecoveryService())->requestByEmail(
                $_POST['repair_email'],
                (string) ($_SERVER['REMOTE_ADDR'] ?? '')
            );

            // The reply never depends on the address: unknown, blocked, mail failure and
            // success all read the same, so the form cannot be used to find manager accounts.
            $output .= $status === \EvolutionCMS\Services\PasswordRecoveryService::REQUEST_THROTTLED
                ? '<p class="FMP-message error" role="alert">' . e(\Lang::get('global.password_recovery_throttled')) . '</p>'
                : '<p class="FMP-message" role="status">' . e(\Lang::get('global.password_recovery_requested')) . '</p>';
        }
        return $output . $this->makeTemplate('repair_button', 'manager_login_tpl', $plh, false);
    }

    /**
     * Kept for themes and extras that call it directly; the message itself is built by
     * PasswordRecoveryService so there is only one copy of the recovery mail.
     *
     * @param string $email
     * @param string $hash
     * @param string $mode
     * @return string
     */
    public function sendRepairMail($email, $hash, $mode)
    {
        $attributes = UserAttribute::where('email', $email)->first();
        $user = is_null($attributes)
            ? null
            : \EvolutionCMS\Models\User::query()->find($attributes->internalKey);

        $rs = is_null($user)
            ? false
            : (new \EvolutionCMS\Services\PasswordRecoveryService())->sendRecoveryMail($user, $hash, $mode);

        if (!$rs) return '<span class="error">' . \Lang::get('global.error_sending_email') . '</span>';

        return '<p><b>' . \Lang::get('global.email_sent') . '</b></p>';
    }
}
