<?php namespace EvolutionCMS;

use EvolutionCMS\Exceptions\InvalidFieldException;
use EvolutionCMS\Exceptions\TableNotDefinedException;
use EvolutionCMS\Exceptions\UnknownFetchTypeException;
use Carbon\Carbon;
use EvolutionCMS\Models\ActiveUser;
use EvolutionCMS\Models\ActiveUserLock;
use EvolutionCMS\Models\ActiveUserSession;
use EvolutionCMS\Models\DocumentGroup;
use EvolutionCMS\Models\EventLog;
use EvolutionCMS\Models\MembergroupAccess;
use EvolutionCMS\Models\MembergroupName;
use EvolutionCMS\Models\SiteContent;
use EvolutionCMS\Models\SitePlugin;
use EvolutionCMS\Models\SiteTmplvar;
use EvolutionCMS\Models\User;
use EvolutionCMS\Support\HttpExceptionResponse;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use PHPMailer\PHPMailer\Exception;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Exception\MethodNotAllowedException;
use TemplateProcessor;
use UrlProcessor;

/**
 * @phpstan-consistent-constructor
 * @see: https://github.com/laravel/framework/blob/5.6/src/Illuminate/Foundation/Bootstrap/LoadConfiguration.php
 * @property Mail $mail
 *      $this->loadExtension('MODxMailer');
 * @property Database $db
 *      $this->loadExtension('DBAPI')
 * @property Legacy\PhpCompat $phpcompat
 *      $this->loadExtension('PHPCOMPAT');
 * @property Legacy\Modifiers $filter
 *      $this->loadExtension('MODIFIERS');
 * @property Support\MakeTable $table
 *      $this->loadExtension('makeTable');
 * @property Legacy\ManagerApi $manager
 *      $this->loadExtension('ManagerAPI');
 * @property Legacy\PasswordHash $phpass
 *      $this->loadExtension('phpass');
 * @property Parser $tpl
 */
class Core extends AbstractLaravel implements Interfaces\CoreInterface
{
    use Traits\Settings {
        Traits\Settings::getSettings as loadConfig;
    }
    use Traits\Path, Traits\Helpers;

    /**
     * event object
     * @var Event
     */

    public $event;
    /**
     * event object
     * @var Event
     * @deprecated
     */
    public $Event;

    /**
     * @var array
     */
    public $pluginEvent = [];

    /**
     * What the clearCache() call under way has cleared, null outside one.
     *
     * @var list<int|string>|null
     */
    private ?array $cacheCleared = null;

    /**
     * @var array
     */
    public $configGlobal = []; // contains backup of settings overwritten by user-settings
    public $rs;
    public $result;
    public $sql;
    public $debug = false;
    public $documentIdentifier = 0;
    public $documentMethod;
    public $documentGenerated;
    public $documentContent;

    /**
     * The view the current document is rendered from, or '' when it is rendered
     * from template code by the parser.
     *
     * A template whose alias resolves to a file under a view path is handed to
     * Laravel's view factory, and parseDocumentSource() is then skipped - so by
     * the time OnLoadWebDocument fires, documentContent holds finished HTML
     * from another engine rather than template source. A listener that
     * transforms template code has to be able to tell the two apart, and
     * calling TemplateProcessor::getBladeDocumentContent() again to find out is
     * not free: it can run a controller's main() a second time.
     *
     * @var string
     * @since 3.5.9
     */
    public $documentTemplateView = '';

    /**
     * Whether the DocumentParser runs over what the template produced - False for a document rendered from a file
     * Plugin view engine switches it to true on OnLoadWebDocument to not re-implement a parser.
     *
     * @since 3.5.8
     */
    public $runDocumentParser = true;
    public $documentOutput;
    public $tstart = 0;
    public $mstart = 0;
    /**
     * Conditional-tag commands referenced by index from the source generated in
     * mergeConditionalTagsContent(), so they never have to be quoted into it.
     *
     * @var array<int, string>
     */
    private $ctagCmds = [];

    /**
     * Extensions @FILE refuses to serve. `.php` alone left `.phtml`/`.php5`/`.inc` readable as
     * plain text, which discloses their source.
     *
     * @var string[]
     */
    private const AT_BIND_FILE_DENIED_EXTENSIONS = [
        '.php', '.php3', '.php4', '.php5', '.php7', '.php8', '.phps', '.phtml', '.phar', '.inc',
    ];

    /**
     * The request has been given to the parser.
     *
     * @var bool
     */
    protected $parserStarted = false;

    public $minParserPasses = 2;
    public $maxParserPasses = 10;
    public $documentObject = [];
    public $templateObject;
    public $snippetObjects;
    public $stopOnNotice = false;
    public $executedQueries = 0;
    public $queryTime = 0;
    public $currentSnippet;
    public $documentName;
    public $aliases;
    public $visitor;
    public $entrypage;
    /**
     * @deprecated use UrlProcessor::getFacadeRoot()->documentListing
     */
    public $documentListing = [];
    /**
     * feed the parser the execution start time
     * @var bool
     */
    public $dumpSnippets = false;
    public $snippetsCode;
    public $snippetsTime = [];
    public $chunkCache = [];
    public $snippetCache = [];
    public $modulesFromFile = [];
    /**
     * Snippets and chunks registered from code, for the Elements page: type => name => registering file.
     * Filled in the manager only.
     * @var array<string, array<string, string>>
     */
    public $elementsFromCode = ['snippet' => [], 'chunk' => []];
    public $contentTypes;
    public $dumpSQL = false;
    public $queryCode;
    /**
     * @deprecated use UrlProcessor::getFacadeRoot()->virtualDir
     */
    public $virtualDir;
    public $placeholders = [];
    public $sjscripts = [];
    public $jscripts = [];
    public $loadedjscripts = [];
    public $documentMap = [];
    public $forwards = 3;
    protected $forwardTargets = [];
    public $error_reporting = 1;
    public $dumpPlugins = false;
    public $pluginsCode;
    public $pluginsTime = [];
    public $pluginCache = [];
    /**
     * @deprecated use UrlProcessor::getFacadeRoot()->aliasListing
     */
    public $aliasListing = [];
    public $lockedElements = null;
    public $tmpCache = [];
    private array $childIdsCache = [];
    private array $childMapCache = [];
    private array $templateVarsCache = [];
    private $version = [];
    public $extensions = [];
    public $cacheKey = '';
    public $recentUpdate = 0;
    public $useConditional = false;
    protected $systemCacheKey = '';
    public $snipLapCount = 0;
    public $messageQuitCount;
    public $time;
    public $sid;
    private $q;
    public $decoded_request_uri;
    /**
     * @var Legacy\DeprecatedCore
     * @deprecated use ->getDeprecatedCore()
     */
    public $old;

    /**
     * @deprecated
     * @var array|false
     */
    public $_TVnames = false;

    /** @var UrlProcessor|null */
    public $urlProcessor;

    /**
     * @deprecated Needs for the newChunkie class by Thomas Jakobi
     * @var array
     */
    public $chunkieCache = [];

    /**
     * @deprecated Needs for the modxRTEbridge class
     * @var array
     */
    public $modxRTEbridge = [];

    /**
     * @var array
     */
    private $dataForView = [];

    /**
     * @var string
     */
    private $context = '';

    /**
     * @param string $type One of: chunks, tvs, snippets, snippetParams
     * @return bool
     */
    public function isHtmlCommentNeeded($type)
    {
        $htmlComment = $this->getConfig('html_comment', '');
        if (empty($htmlComment)) {
            return false;
        }
        $types = array_map('trim', explode(',', $htmlComment));

        return in_array($type, $types, true);
    }

    /**
     * @throws \Exception
     */
    public function __construct()
    {
        $this->tstart = get_by_key($_SERVER, 'REQUEST_TIME_FLOAT', 0);
        $this->instance('path', $this->path());
        $this->instance('path.base', $this->basePath());
        $this->instance('path.lang', $this->langPath());
        $this->instance('path.config', $this->configPath());
        $this->instance('path.public', $this->publicPath());
        $this->instance('path.storage', $this->storagePath());
        $this->instance('path.database', $this->databasePath());
        $this->instance('path.resources', $this->resourcePath());
        $this->instance('path.bootstrap', $this->bootstrapPath());

        /**
         * Laravel: $this->config instance of the Illuminate\Config\Repository
         * EvolutionCMS: $this->config is array
         * Before loading the provider we merge settings!!!
         * @TODO: This is dirty code. Any ideas?
         */
        $this->saveConfig = $this->config;
        $this->booting(function () {
            $this->config = $this->configCompatibility();
        });
        parent::__construct();

        if (class_exists(\EvolutionCMS\Runtime\WorkerRuntime::class, false)) {
            \EvolutionCMS\Runtime\WorkerRuntime::captureApplication($this);
        }
        $this->initialize();
    }

    public function initialize()
    {
        $this->scheduleTermination();
        if (defined('EVO_SESSION') && EVO_SESSION) {
            \EvoSessionProxy::init();
        } elseif (class_exists('EvoSessionProxy', false) && \EvoSessionProxy::startsAfterBoot()
            && !is_cli() && session_status() === PHP_SESSION_NONE && !\EvoSessionProxy::disabled()) {
            startCMSSession();
        }

        if ($this->isLoggedIn('mgr')) {
            ini_set('display_errors', 1);
        }
        // events
        $this->event = new Event();
        $this->Event = &$this->event; //alias for backward compatibility
        $this->time = $_SERVER['REQUEST_TIME']; // for having global timestamp

        $this->getService('ExceptionHandler');
        $this->checkAuth();
        $this->getSettings();
        $this->q = UrlProcessor::cleanQueryString(is_cli() ? '' : get_by_key($_GET, 'q', ''));

        $routes = $this->router->getRoutes();
        $routes->refreshNameLookups();
        $routes->refreshActionLookups();
    }

    /**
     * @return self
     * @throws \Exception
     */
    public static function getInstance()
    {
        if (self::$instance === null) {
            $kept = class_exists(\EvolutionCMS\Runtime\WorkerRuntime::class, false)
                ? \EvolutionCMS\Runtime\WorkerRuntime::reuseApplication(static::class)
                : null;
            self::$instance = $kept ?? new static();
        }

        return self::$instance;
    }

    /**
     * @see: https://stackoverflow.com/a/13186679/2323306
     * @param string $name
     * @return mixed|null
     */
    public function __get($name)
    {
        if ($this->hasEvolutionProperty($name)) {
            if ($this->getConfig('error_reporting') > 99) {
                trigger_error(
                    'Property EvolutionCMS\Core::$' . $name . ' is deprecated and should no longer be used. ',
                    E_USER_DEPRECATED
                );
            }
            return $this->getEvolutionProperty($name);
        }

        return parent::__get($name);
    }

    /**
     * @param $method_name
     * @param $arguments
     * @return mixed
     */
    function __call($method_name, $arguments)
    {
        $old = $this->getDeprecatedCore();
        if (method_exists($old, $method_name)) {
            if ($this->getConfig('error_reporting') > 99) {
                trigger_error(
                    'The EvolutionCMS\Core::' . $method_name . '() method is deprecated and should no longer be used. ',
                    E_USER_DEPRECATED
                );
            }

            return call_user_func_array([$old, $method_name], $arguments);
        }

        trigger_error(
            'The EvolutionCMS\Core::' . $method_name . '() method is undefined',
            E_USER_ERROR
        );
    }

    /**
     * @param string $connector
     * @return bool
     */
    public function checkSQLconnect($connector = 'db')
    {
        $flag = false;
        if (is_scalar($connector) && !empty($connector) && isset($this->{$connector}) && $this->{$connector} instanceof Interfaces\DatabaseInterface) {
            $flag = (bool) $this->{$connector}->conn;
        }

        return $flag;
    }


    /**
     *
     */
    public function checkAuth($context = '')
    {
        if (empty($context)) {
            $context = $this->getContext();
        }
        if (evo()->getLoginUserID($context) !== false) {
            $result = $this->checkAccess(evo()->getLoginUserID($context));
            if ($result === false) {
                \UserManager::logout();
                if (IN_MANAGER_MODE) {
                    evo()->sendRedirect('/' . MGR_DIR);
                }
            }
        }

    }

    /**
     * @param $userId
     * @return bool
     */
    public function checkAccess($userId): bool
    {
        // one query for the three block columns; a user without an attributes row passes as before
        $row = User::query()
            ->leftJoin('user_attributes', 'user_attributes.internalKey', '=', 'users.id')
            ->where('users.id', (int) $userId)
            ->first(['users.id', 'user_attributes.blocked', 'user_attributes.blockeduntil', 'user_attributes.blockedafter']);
        if (is_null($row)) {
            return false;
        }
        if ((int) $row->blocked != 0) {
            return false;
        }
        if ((int) $row->blockeduntil > time()) {
            return false;
        }
        if ((int) $row->blockedafter < time() && (int) $row->blockedafter > 0) {
            return false;
        }
        return true;
    }

    /**
     * Loads an extension from the extenders folder.
     * You can load any extension creating a boot file:
     * EVO_MANAGER_PATH."includes/extenders/ex_{$extname}.inc.php"
     * $extname - extension name in lowercase
     *
     * @param $extname
     * @param bool $reload
     * @return bool
     * @deprecated use getService
     */
    public function loadExtension($extname, $reload = true)
    {
        if ($this->isEvolutionProperty($extname)) {
            return $this->getEvolutionProperty($extname);
        }

        $out = false;
        $found = false;
        $flag = ($reload || !in_array($extname, $this->extensions));
        if ($this->checkSQLconnect('db') && $flag) {
            $evtOut = $this->invokeEvent('OnBeforeLoadExtension', ['name' => $extname, 'reload' => $reload]);
            if (is_array($evtOut) && count($evtOut) > 0) {
                $out = array_pop($evtOut);
            }
        }
        if (!$out && $flag) {
            $extname = trim(str_replace(['..', '/', '\\'], '', strtolower($extname)));
            $filename = EVO_MANAGER_PATH . "includes/extenders/ex_{$extname}.inc.php";
            $out = is_file($filename) ? include $filename : false;
        }
        if ($out && !in_array($extname, $this->extensions)) {
            $this->extensions[] = $extname;
        }

        return $out;
    }

    /**
     * Returns the current micro time
     *
     * @return float
     */
    public function getMicroTime()
    {
        [$usec, $sec] = explode(' ', microtime());

        return ((float) $usec + (float) $sec);
    }

    /**
     * Redirect
     *
     * @param string $url Target URL for redirection
     * @param int $count_attempts Number of redirect attempts (to prevent loops)
     * @param string $type Redirect type: REDIRECT_REFRESH, REDIRECT_META, REDIRECT_SCRIPT, REDIRECT_HEADER (default)
     * @param string|int $responseCode HTTP 30x response code
     * @param bool $allowExternal Allow validated HTTP(S) targets from trusted resource links, never request input
     * @return bool|null
     * @global string $base_url
     * @global string $site_url
     */
    public function sendRedirect(string $url, int $count_attempts = 0, string $type = '', string|int $responseCode = '', bool $allowExternal = false): ?bool
    {
        if (empty($url)) {
            return false;
        }

        // Prevent redirect loops
        if ($count_attempts === 1) {
            $currentNumberOfRedirects = isset($_REQUEST['err']) ? (int) $_REQUEST['err'] : 0;

            if ($currentNumberOfRedirects > 3) {
                $this->getService('ExceptionHandler')->messageQuit(
                    'Redirection attempt failed - please ensure the document you\'re trying to redirect to exists.' .
                    '<p>Redirection URL: <i>' . htmlspecialchars($url) . '</i></p>'
                );
            }

            $currentNumberOfRedirects++;
            $url .= (str_contains($url, '?') ? '&' : '?') . "err=$currentNumberOfRedirects";
        }

        // Request-derived redirects stay local; stored resource links explicitly opt in.
        $allowed = $allowExternal
            ? $this->isWeblinkRedirectTarget($url, EVO_SITE_URL)
            : $this->isLocalRedirectTarget($url, EVO_SITE_URL);
        if (!$allowed) {
            $this->getService('ExceptionHandler')->messageQuit(
                'External or invalid redirect not allowed: <i>' . htmlspecialchars($url) . '</i>'
            );
        }

        // Fix: Prevent header injection by checking for newlines in all redirect types
        if (str_contains($url, "\n") || str_contains($url, "\r")) {
            $this->getService('ExceptionHandler')->messageQuit('No newline allowed in redirect URL.');
        }

        // Define redirect header
        if ($type === 'REDIRECT_REFRESH') {
            $header = 'Refresh: 0;URL=' . $url;
        } elseif ($type === 'REDIRECT_SCRIPT') {
            echo '<script>document.location.href = ' . json_encode($url) . ';</script>' . "\n";
            evo_exit();
        } elseif ($type === 'REDIRECT_META') {
            echo '<META HTTP-EQUIV="Refresh" CONTENT="0; URL=' . htmlspecialchars($url) . '" />';
            evo_exit();
        } else { // default: REDIRECT_HEADER
            $header = 'Location: ' . $url;
        }

        // Handle HTTP response code
        $responseCodes = [
            300 => 'Multiple Choices',
            301 => 'Moved Permanently',
            302 => 'Found',
            303 => 'See Other',
            304 => 'Not Modified',
            305 => 'Use Proxy',
            306 => 'Switch Proxy',
            307 => 'Temporary Redirect',
            308 => 'Permanent Redirect',
        ];

        $code = (int) $responseCode;
        if (!isset($responseCodes[$code])) {
            $code = 302;
        }

        // Persist session data and emit the session cookie before exit() so the
        // browser receives the Set-Cookie header even when the redirect bypasses
        // Laravel's StartSession middleware response phase (e.g. after login).
        if (defined('EVO_SESSION') && EVO_SESSION) {
            \EvoSessionProxy::saveAndEmitCookie();
        }

        header('HTTP/1.1 ' . $code . ' ' . $responseCodes[$code]);

        // Set redirection header if applicable
        if (!empty($header)) {
            header($header);
        }

        evo_exit(0);
    }

    /**
     * Decide whether a redirect target stays on this site.
     *
     * Relative paths pass, absolute URLs pass only when the host is our own. Everything else
     * is refused - including the two shapes that carry no scheme and therefore used to skip
     * the check entirely: "//evil.tld" is protocol-relative, and browsers normalise the
     * backslash variants ("/\evil.tld", "\/evil.tld") to the same thing before following
     * the Location header.
     *
     * @param string $url the target as it would be sent to the browser
     * @param string $siteUrl EVO_SITE_URL, or any absolute URL naming this site
     * @return bool
     * @since 3.5.8
     */
    public function isLocalRedirectTarget(string $url, string $siteUrl): bool
    {
        // The URL parser used by browsers strips ASCII whitespace/control characters before
        // resolving a target (and strips tabs and newlines within it). parse_url() does not, so
        // accepting them would let a value such as " //evil.tld" masquerade as a relative path.
        if (preg_match('/[\x00-\x20\x7f]/', $url) === 1) {
            return false;
        }

        // Browsers read a backslash in the authority position as a slash, so the check has to
        // read it that way too before deciding whether an authority is present at all.
        $normalized = str_replace('\\', '/', $url);

        $parsed = parse_url($normalized);
        if ($parsed === false) {
            return false;
        }

        $hasAuthority = isset($parsed['host']) || str_starts_with($normalized, '//');

        if (!isset($parsed['scheme']) && !$hasAuthority) {
            return true; // a relative path, which can only stay on this site
        }

        if (isset($parsed['scheme']) && !in_array(strtolower($parsed['scheme']), ['http', 'https'], true)) {
            return false;
        }

        $host = isset($parsed['host']) ? (string) $parsed['host'] : '';
        if ($host === '') {
            return false; // "//" with nothing behind it, or an authority we could not read
        }

        $siteHost = parse_url($siteUrl, PHP_URL_HOST);

        return is_string($siteHost) && $siteHost !== '' && strcasecmp($host, $siteHost) === 0;
    }

    /**
     * Validate a stored resource link without relaxing the default local redirect guard.
     *
     * Relative resource paths remain local. Absolute targets require HTTP(S), a valid
     * host and no credentials, backslashes or raw/encoded control characters.
     *
     * @param string $url Resolved target from the resource content
     * @param string $siteUrl Absolute site URL for relative target validation
     * @return bool
     * @since 3.6.0
     */
    public function isWeblinkRedirectTarget(string $url, string $siteUrl): bool
    {
        if ($url === '' || preg_match('/[\x00-\x20\x7f]/', $url)
            || preg_match('/%(?:0[0-9a-f]|1[0-9a-f]|7f)/i', $url)
            || str_contains($url, '\\')) {
            return false;
        }

        $parts = parse_url($url);
        if ($parts === false || isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }
        if (!isset($parts['scheme'])) {
            return !isset($parts['host']) && $this->isLocalRedirectTarget($url, $siteUrl);
        }

        return in_array(strtolower($parts['scheme']), ['http', 'https'], true)
            && !empty($parts['host'])
            && filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * Forwards request processing to another document id within the current request.
     *
     * The method tracks visited targets to stop only real forward loops, while still allowing
     * legitimate first-pass self-forwards used by integrations and routing plugins.
     *
     * @param mixed $id
     * @param string $responseCode
     * @return never
     */
    public function sendForward($id, $responseCode = '')
    {
        $targetKey = is_scalar($id) ? (string) $id : gettype($id);
        $this->forwardTargets[$targetKey] = ($this->forwardTargets[$targetKey] ?? 0) + 1;

        $isSelfForward = ($this->documentMethod === 'id' && (string) $this->documentIdentifier === (string) $id);
        $isRepeatedTarget = $this->forwardTargets[$targetKey] > 1;
        if ($isRepeatedTarget) {
            $this->handleForwardLoop($id, $responseCode, $isSelfForward ? 'self_forward' : 'repeated_target');
        }

        if ($this->forwards > 0) {
            $this->forwards = $this->forwards - 1;
            $this->documentIdentifier = $id;
            $this->documentMethod = 'id';
            if ($responseCode) {
                header($responseCode);
            }
            $this->prepareResponse();
            evo_exit();
        }

        $this->getService('ExceptionHandler')->messageQuit("Internal Server Error id={$id}");
        header('HTTP/1.0 500 Internal Server Error');
        evo_exit('<h1>ERROR: Too many forward attempts!</h1><p>The request could not be completed due to too many unsuccessful forward attempts.</p>');
    }

    /**
     * Stops execution when a forward loop is detected, logs an error, and returns a minimal raw response.
     *
     * This is intentionally only invoked when the same target is forwarded to repeatedly within one request to avoid
     * adding DB overhead on normal requests and to preserve legitimate self-forward flows used by integrations.
     *
     * @param mixed $target
     * @param string $responseCode
     * @param string $loopType
     * @return never
     */
    protected function handleForwardLoop($target, string $responseCode = '', string $loopType = 'unknown')
    {
        $status = 500;
        if ($responseCode !== '' && preg_match('/\\b(\\d{3})\\b/', $responseCode, $m)) {
            $status = (int)$m[1];
            header($responseCode);
        } else {
            header('HTTP/1.0 500 Internal Server Error');
        }
        header('Content-Type: text/html; charset=UTF-8');

        $docInfo = null;
        if (is_scalar($target) && ctype_digit((string) $target)) {
            try {
                $doc = SiteContent::select('id', 'deleted', 'published')->where('id', (int)$target)->first();
                if ($doc === null) {
                    $docInfo = ['status' => 'missing'];
                } else {
                    $docInfo = [
                        'status' => ((int)$doc->deleted === 1) ? 'deleted' : 'exists',
                        'deleted' => (int)$doc->deleted,
                        'published' => (int)$doc->published,
                    ];
                }
            } catch (\Throwable $e) {
                $docInfo = ['status' => 'unknown', 'error' => $e->getMessage()];
            }
        }

        Log::warning('Forward loop detected', [
            'loop_type' => $loopType,
            'request_uri' => $_SERVER['REQUEST_URI'] ?? null,
            'document_method' => $this->documentMethod ?? null,
            'document_identifier' => $this->documentIdentifier ?? null,
            'target' => $target,
            'target_attempts' => $this->forwardTargets[is_scalar($target) ? (string)$target : gettype($target)] ?? null,
            'forwards_remaining' => $this->forwards,
            'response' => $responseCode,
            'error_page' => (int) $this->getConfig('error_page', 0),
            'unauthorized_page' => (int) $this->getConfig('unauthorized_page', 0),
            'site_start' => (int) $this->getConfig('site_start', 0),
            'target_doc' => $docInfo,
        ]);

        $errorPageId = (int)$this->getConfig('error_page', 0);
        if (
            $errorPageId > 0
            && (string)$errorPageId !== (string)$target
            && (string)$errorPageId !== (string)($this->documentIdentifier ?? '')
            && (($this->forwardTargets[(string)$errorPageId] ?? 0) === 0)
        ) {
            try {
                $this->forwardTargets[(string)$errorPageId] = 1;
                header('HTTP/1.0 404 Not Found', true, 404);
                $this->documentIdentifier = $errorPageId;
                $this->documentMethod = 'id';
                $this->prepareResponse();
                evo_exit();
            } catch (\Throwable $e) {
                if ($e instanceof \EvolutionCMS\Runtime\RequestTerminated) {
                    throw $e;
                }
                Log::warning('Forward loop fallback to error_page failed', [
                    'loop_type' => $loopType,
                    'request_uri' => $_SERVER['REQUEST_URI'] ?? null,
                    'target' => $target,
                    'error_page' => $errorPageId,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if (file_exists(EVO_BASE_PATH . 'views/' . (int)$status . '.html')) {
            header('HTTP/1.0 404 Not Found', true, (int)$status);
            echo file_get_contents(EVO_BASE_PATH . 'views/' . (int)$status . '.html');
            evo_exit();
        }

        echo '<h1>ERROR: Forward loop detected</h1>';
        echo '<p>The request could not be completed due to an internal forward loop.</p>';
        echo '<p>Status: ' . $status . '</p>';
        echo '<p>Target: ' . htmlspecialchars(is_scalar($target) ? (string)$target : gettype($target), ENT_QUOTES) . '</p>';
        if (is_array($docInfo)) {
            echo '<p>Target document: ' . htmlspecialchars((string)($docInfo['status'] ?? 'unknown'), ENT_QUOTES) . '</p>';
        }
        evo_exit();
    }

    /**
     * Redirect to the error page, by calling sendForward(). This is called for example when the page was not found.
     * @param bool $noEvent
     */
    public function sendErrorPage($noEvent = false)
    {
        $this->setSystemCacheKey('notfound');
        if (!$noEvent) {
            $uri = $_SERVER['REQUEST_URI'] ?? '';
            $uri = is_string($uri) ? $uri : '';
            $path = str_starts_with($uri, '/')
                ? substr($uri, 0, strcspn($uri, '?#'))
                : parse_url($uri, PHP_URL_PATH);

            $this->invokeEvent('OnPageNotFound', [
                'request_uri' => is_string($path) ? $path : '',
                'request_method' => is_string($_SERVER['REQUEST_METHOD'] ?? null) ? $_SERVER['REQUEST_METHOD'] : 'GET',
            ]);
        }
        $url = UrlProcessor::getNotFoundPageId();

        $this->sendForward($url, 'HTTP/1.0 404 Not Found');
    }

    /**
     * @param bool $noEvent
     * @return never
     */
    public function sendUnauthorizedPage($noEvent = false)
    {
        // invoke OnPageUnauthorized event
        $_REQUEST['refurl'] = $this->documentIdentifier;
        $this->setSystemCacheKey('unauth');
        if (!$noEvent) {
            $this->invokeEvent('OnPageUnauthorized');
        }

        $this->sendForward(UrlProcessor::getUnAuthorizedPageId(), 'HTTP/1.1 401 Unauthorized');
        evo_exit();
    }

    /**
     * Returns the document identifier of the current request
     *
     * @param string $method id and alias are allowed
     * @return int|void
     */
    public function getDocumentIdentifier($method)
    {
        // function to test the query and find the retrieval method
        if ($method === 'alias') {
            return $_REQUEST['q'];
        }

        $id_ = filter_input(INPUT_GET, 'id');
        if ($id_) {
            if (preg_match('@^[1-9]\d*$@', $id_)) {
                return $id_;
            }

            $this->sendErrorPage();
        } elseif (Str::contains($_SERVER['REQUEST_URI'], 'index.php/')) {
            $this->sendErrorPage();
        } else {
            return $this->getConfig('site_start');
        }
    }

    /**
     * Check for manager or webuser login session since v1.2
     *
     * @param string $context 'mgr' or 'web'
     * @return bool
     */
    public function isLoggedIn(string $context = ''): bool
    {
        if (empty($context)) {
            $mgr = 'mgrValidated';
            $web = 'webValidated';
            return is_cli() || (isset($_SESSION[$mgr]) && !empty($_SESSION[$mgr])) || (isset($_SESSION[$web]) && !empty($_SESSION[$web]));
        }

        $_ = $context . 'Validated';
        return is_cli() || (isset($_SESSION[$_]) && !empty($_SESSION[$_]));
    }

    /**
     * Check for manager login session
     *
     * @return boolean
     */
    public function checkSession()
    {
        return $this->isLoggedin();
    }

    /**
     * Checks, if a the result is a preview
     *
     * @return boolean
     */
    public function checkPreview()
    {
        return ($this->isLoggedIn() == true) && isset($_REQUEST['z']) && $_REQUEST['z'] === 'manprev';
    }

    /**
     * check if site is offline
     *
     * @return boolean
     */
    public function checkSiteStatus()
    {
        if ($this->getConfig('site_status')) {
            return true;
        }

        if ($this->isLoggedin('mgr')) {
            return true;
        }  // site online
        // site offline but launched via the manager

        return false; // site is offline
    }

    /**
     * @deprecated use UrlProcessor::cleanDocumentIdentifier()
     */
    public function cleanDocumentIdentifier($qOrig): string
    {
        return UrlProcessor::cleanDocumentIdentifier($qOrig, $this->documentMethod);
    }

    /**
     * @param $id
     * @return array|mixed|null|string
     */
    public function makePageCacheKey($id)
    {
        $hash = $id;
        $tmp = null;
        $params = [];
        $cacheKey = $this->getSystemCacheKey();
        if (!empty($cacheKey)) {
            $hash = $cacheKey;
        } else {
            if (!empty($_GET)) {
                // Sort GET parameters so that the order of parameters on the HTTP request don't affect the generated cache ID.
                $params = $_GET;
                ksort($params);
                $hash .= '_' . md5(http_build_query($params));
            }
        }
        $evtOut = $this->invokeEvent("OnMakePageCacheKey", ["hash" => &$hash, "id" => $id, 'params' => $params]);
        if (is_array($evtOut) && count($evtOut) > 0) {
            $tmp = array_pop($evtOut);
        }

        return empty($tmp) ? $hash : $tmp;
    }

    /**
     * @param $id
     * @param bool $loading
     * @return string
     */
    public function checkCache($id, $loading = false)
    {
        return $this->getDocumentObjectFromCache($id, $loading);
    }

    /**
     * Check the cache for a specific document/resource
     *
     * @param int $id
     * @param bool $loading
     * @return string
     */
    public function getDocumentObjectFromCache($id, $loading = false)
    {
        $key = ($this->getConfig('cache_type') == 2) ? $this->makePageCacheKey($id) : $id;
        if ($loading) {
            $this->cacheKey = $key;
        }

        $cache_path = $this->getHashFile($key);

        if (!is_file($cache_path)) {
            $this->documentGenerated = 1;

            return '';
        }
        $content = file_get_contents($cache_path, false);
        if (substr($content, 0, 5) === '<?php') {
            $content = substr($content, strpos($content, '?>') + 2);
        } // remove php header
        $a = explode('<!--__MODxCacheSpliter__-->', $content, 2);
        if (count($a) == 1) {
            $result = $a[0];
        } // return only document content
        else {
            $docObj = unserialize($a[0], ['allowed_classes' => false]); // rebuild document object; arrays only, no POP chains
            // check page security
            if ($this->isFrontend() && $docObj['privateweb'] && isset($docObj['__MODxDocGroups__'])) {
                $pass = false;
                $usrGrps = $this->getUserDocGroups();
                $docGrps = explode(',', $docObj['__MODxDocGroups__']);
                // check is user has access to doc groups
                if (is_array($usrGrps)) {
                    foreach ($usrGrps as $k => $v) {
                        if (!in_array($v, $docGrps)) {
                            continue;
                        }
                        $pass = true;
                        break;
                    }
                }
                // diplay error pages if user has no access to cached doc
                if (!$pass) {
                    if ($this->getConfig('unauthorized_page')) {
                        // check if file is not public
                        $documentGroups = DocumentGroup::where('document', $id);
                        $total = $documentGroups->count();
                    } else {
                        $total = 0;
                    }

                    if ($total > 0) {
                        $this->sendUnauthorizedPage();
                    } else {
                        $this->sendErrorPage();
                    }

                    evo_exit(); // stop here
                }
            }

            // Grab the Scripts
            if (isset($docObj['__MODxSJScripts__'])) {
                $this->sjscripts = $docObj['__MODxSJScripts__'];
            }
            if (isset($docObj['__MODxJScripts__'])) {
                $this->jscripts = $docObj['__MODxJScripts__'];
            }

            // Remove intermediate variables
            unset($docObj['__MODxDocGroups__'], $docObj['__MODxSJScripts__'], $docObj['__MODxJScripts__']);

            $this->documentObject = $docObj;

            $result = $a[1]; // return document content
        }

        $this->documentGenerated = 0;
        // invoke OnLoadWebPageCache  event
        $this->documentContent = $result;
        $this->invokeEvent('OnLoadWebPageCache');

        return $result;
    }

    /**
     * Final processing and output of the document/resource.
     *
     * - runs uncached snippets
     * - add javascript to <head>
     * - removes unused placeholders
     * - converts URL tags [~...~] to URLs
     *
     * @param boolean $noEvent Default: false
     * @param boolean $postParse Default: true
     */
    public function outputContent($noEvent = false, $postParse = true)
    {
        $this->documentOutput = $this->documentContent;

        if ($this->documentGenerated == 1
            && $this->documentObject['cacheable'] == 1
            && $this->documentObject['type'] === 'document'
            && $this->documentObject['published'] == 1
        ) {
            if ($this->sjscripts) {
                $this->documentObject['__MODxSJScripts__'] = $this->sjscripts;
            }
            if ($this->jscripts) {
                $this->documentObject['__MODxJScripts__'] = $this->jscripts;
            }
        }

        // check for non-cached snippet output
        if ($postParse && Str::contains($this->documentOutput, '[!')) {
            $this->recentUpdate = $_SERVER['REQUEST_TIME'] + $this->getConfig('server_offset_time', 0);

            $this->documentOutput = str_replace('[!', '[[', $this->documentOutput);
            $this->documentOutput = str_replace('!]', ']]', $this->documentOutput);
            $this->minParserPasses = 2;
            // Parse document source
            $this->documentOutput = $this->parseDocumentSource($this->documentOutput);
        }

        // Moved from prepareResponse() by sirlancelot
        // Insert Startup jscripts & CSS scripts into template - template must have a <head> tag
        if ($js = $this->getRegisteredClientStartupScripts()) {
            // change to just before closing </head>
            // $this->documentContent = preg_replace("/(<head[^>]*>)/i", "\\1\n".$js, $this->documentContent);
            $this->documentOutput = preg_replace("/(<\/head>)/i", $js . "\n\\1", $this->documentOutput);
        }

        // Insert jscripts & html block into template - template must have a </body> tag
        if ($js = $this->getRegisteredClientScripts()) {
            $this->documentOutput = preg_replace("/(<\/body>)/i", $js . "\n\\1", $this->documentOutput);
        }
        // End fix by sirlancelot
        if ($postParse) {
            $this->documentOutput = $this->cleanUpMODXTags($this->documentOutput);

            $this->documentOutput = $this->rewriteUrls($this->documentOutput);
        }

        // send out content-type and content-disposition headers
        if (IN_PARSER_MODE == "true") {
            $type = !empty($this->contentTypes[$this->documentIdentifier]) ? $this->contentTypes[$this->documentIdentifier] : "text/html";
            header('Content-Type: ' . $type . '; charset=' . $this->getConfig('modx_charset'));
            //            if (($this->documentIdentifier == $this->config['error_page']) || $redirect_error)
            //                header('HTTP/1.0 404 Not Found');
            if (!$this->checkPreview() && $this->documentObject['content_dispo'] == 1) {
                if ($this->documentObject['alias']) {
                    $name = $this->documentObject['alias'];
                } else {
                    // strip title of special characters
                    $name = $this->documentObject['pagetitle'];
                    $name = strip_tags($name);
                    $name = $this->cleanUpMODXTags($name);
                    $name = strtolower($name);
                    $name = preg_replace('/&.+?;/', '', $name); // kill entities
                    $name = preg_replace('/[^\.%a-z0-9 _-]/', '', $name);
                    $name = preg_replace('/\s+/', '-', $name);
                    $name = preg_replace('|-+|', '-', $name);
                    $name = trim($name, '-');
                }
                $header = 'Content-Disposition: attachment; filename=' . $name;
                header($header);
            }
        }
        $this->setConditional();

        $stats = $this->getTimerStats($this->tstart);

        $out =& $this->documentOutput;
        if ($postParse && Str::contains($out, '[^')) {
            $out = str_replace(
                ['[^q^]', '[^qt^]', '[^p^]', '[^t^]', '[^s^]', '[^m^]']
                , [$stats['queries'], $stats['queryTime'], $stats['phpTime'], $stats['totalTime'], $stats['source'], $stats['phpMemory']]
                , $out
            );
        }
        //$this->documentOutput= $out;

        // invoke OnWebPagePrerender event
        if (!$noEvent) {
            $evtOut = $this->invokeEvent(
                'OnWebPagePrerender'
                , ['documentOutput' => &$this->documentOutput]
            );
        }

        $this->documentOutput = removeSanitizeSeed($this->documentOutput);

        if ($postParse) {
            if (Str::contains($this->documentOutput, '\{')) {
                $this->documentOutput = $this->RecoveryEscapedTags($this->documentOutput);
            } elseif (Str::contains($this->documentOutput, '\[')) {
                $this->documentOutput = $this->RecoveryEscapedTags($this->documentOutput);
            }
        }

        // A document leaves past the StartSession middleware, and what follows may send the headers.
        if (defined('EVO_SESSION') && EVO_SESSION) {
            \EvoSessionProxy::emitWantedCookie();
        }

        echo $this->documentOutput;

        if ($this->dumpSQL) {
            echo $this->queryCode;
        }
        if ($this->dumpSnippets) {
            $sc = '';
            $tt = 0;
            foreach ($this->snippetsTime as $s => $v) {
                $t = $v['time'];
                $sname = $v['sname'];
                $sc .= sprintf(
                    '%s. %s (%2.2f ms)<br>'
                    , $s
                    , $sname
                    , $t
                ); // currentSnippet
                $tt += $t;
            }
            echo sprintf(
                '<fieldset><legend><b>Snippets</b> (%s / %2.2f ms)</legend>%s</fieldset><br />'
                , count($this->snippetsTime)
                , $tt
                , $sc
            );
            echo $this->snippetsCode;
        }
        if ($this->dumpPlugins) {
            $ps = '';
            $tt = 0;
            foreach ($this->pluginsTime as $s => $t) {
                $ps .= sprintf(
                    '%s (%2.2f ms)<br>'
                    , $s
                    , $t * 1000
                );
                $tt += $t;
            }
            echo sprintf(
                '<fieldset><legend><b>Plugins</b> (%s / %2.2f ms)</legend>%s</fieldset><br />'
                , count($this->pluginsTime)
                , $tt * 1000
                , $ps
            );
            echo $this->pluginsCode;
        }

        ob_end_flush();
    }

    /**
     * @param $contents
     * @return mixed
     */
    public function RecoveryEscapedTags($contents)
    {
        [$sTags, $rTags] = $this->getTagsForEscape();

        return str_replace($rTags, $sTags, $contents);
    }

    /**
     * @param string $tags
     * @return array[]
     */
    public function getTagsForEscape($tags = '{{,}},[[,]],[!,!],[*,*],[(,)],[+,+],[~,~],[^,^]')
    {
        $srcTags = explode(',', $tags);
        $repTags = [];
        foreach ($srcTags as $tag) {
            $repTags[] = '\\' . $tag[0] . '\\' . $tag[1];
        }

        return [$srcTags, $repTags];
    }

    /**
     * @param $tstart
     * @return array
     */
    public function getTimerStats($tstart)
    {
        $stats = [];

        $stats['totalTime'] = ($this->getMicroTime() - $tstart);
        $stats['queryTime'] = $this->queryTime;
        $stats['phpTime'] = $stats['totalTime'] - $stats['queryTime'];

        $stats['queryTime'] = sprintf('%2.4f s', $stats['queryTime']);
        $stats['totalTime'] = sprintf('%2.4f s', $stats['totalTime']);
        $stats['phpTime'] = sprintf('%2.4f s', $stats['phpTime']);
        $stats['source'] = $this->documentGenerated == 1 ? 'database' : 'cache';
        $stats['queries'] = isset($this->executedQueries) ? $this->executedQueries : 0;
        $stats['phpMemory'] = (memory_get_peak_usage(true) / 1024 / 1024) . ' mb';

        return $stats;
    }

    public function setConditional()
    {
        if (!empty($_POST) || (defined('EVO_API_MODE') && EVO_API_MODE) || $this->getLoginUserID('mgr') || !$this->useConditional || empty($this->recentUpdate)) {
            return;
        }
        $last_modified = gmdate('D, d M Y H:i:s T', $this->recentUpdate);
        $etag = md5($last_modified);
        $HTTP_IF_MODIFIED_SINCE = isset($_SERVER['HTTP_IF_MODIFIED_SINCE']) ? $_SERVER['HTTP_IF_MODIFIED_SINCE'] : false;
        $HTTP_IF_NONE_MATCH = isset($_SERVER['HTTP_IF_NONE_MATCH']) ? $_SERVER['HTTP_IF_NONE_MATCH'] : false;
        header('Pragma: no-cache');

        if ($HTTP_IF_MODIFIED_SINCE == $last_modified || Str::contains($HTTP_IF_NONE_MATCH, $etag)) {
            header('HTTP/1.1 304 Not Modified');
            header('Content-Length: 0');
            evo_exit();
        }

        header('Last-Modified: ' . $last_modified);
        header("ETag: '" . $etag . "'");
    }

    /**
     * Checks the publish state of page. When a scheduled (un)publish time has passed, the heavy work is deferred
     * until after the response has been delivered, so it never delays page output.
     * {@see isScheduledUnpublished()} and {@see prepareResponse()}.
     */
    public function updatePubStatus()
    {
        $cacheRefreshTime = 0;
        $recent_update = 0;
        if (file_exists($this->getSitePublishingFilePath())) {
            @include($this->getSitePublishingFilePath());
        }
        $this->recentUpdate = $recent_update;

        $timeNow = $_SERVER['REQUEST_TIME'] + $this->getConfig('server_offset_time');
        if ($timeNow < $cacheRefreshTime || $cacheRefreshTime == 0) {
            return;
        }

        // A scheduled (un)publish time has passed. Make sure only one request performs the transition and the others
        // just serve their page - the render-time checks keep them correct while the flags are still being synced.
        $lock = @fopen($this->getSitePublishingFilePath() . '.lock', 'c');
        if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
            if (is_resource($lock)) {
                fclose($lock);
            }
            return;
        }

        $this->recentUpdate = $timeNow;

        // Defer the database writes, events and threshold recalculation until the response has been sent to the client.
        // The lock is held for the whole request and released once the deferred sync has completed.
        $this->deferAfterResponse(function () use ($timeNow, $lock) {
            try {
                $this->runPubStatusSync($timeNow);
            } finally {
                flock($lock, LOCK_UN);
                fclose($lock);
            }
        });
    }

    /**
     * Applies the deferred publish-status transition: flips the published flag for pub_date / unpub_date passed docs,
     * fires the matching events, drops only the affected page caches and advances the publish threshold.
     * Runs after the response has been sent.
     * @param int $timeNow
     */
    protected function runPubStatusSync($timeNow)
    {
        // a window whose unpub_date has passed too is over (the same scopes as Refresh site), so it is
        // not published only to be unpublished; Refresh site may run at the same time, and each
        // document is reported by the run that changed it
        $changed = \EvolutionCMS\Models\SiteContent::applyDueStatus((int) $timeNow);
        foreach ($changed['published'] as $id) {
            $this->invokeEvent('OnDocPublished', ['docid' => $id]);
        }
        if ($changed['unpublished'] !== []) {
            // drop only these pages' caches instead of wiping the whole site, in one call
            $this->clearCache(array_map('strval', $changed['unpublished']));
        }
        foreach ($changed['unpublished'] as $id) {
            $this->invokeEvent('OnDocUnPublished', ['docid' => $id]);
        }

        // recalculate the next scheduled (un)publish time without clearing cache
        $cache = new Legacy\Cache();
        $cache->setCachepath($this->bootstrapPath());
        $cache->publishTimeConfig();
    }

    /**
     * Registers a callback to run after sent response. Detaches with *_finish_request() php-fpm, FrankenPHP, LiteSpeed
     * Otherwise runs at shutdown, so it works on every SAPI including Apache mod_php, plain CGI and Windows/IIS
     * @param callable $callback
     */
    public function deferAfterResponse(callable $callback)
    {
        evo_register_shutdown(function () use ($callback) {
            $this->finishRequest();
            try {
                $callback();
            } catch (\Throwable $e) {
                Log::error('Deferred after-response work failed: ' . $e->getMessage(), ['exception' => $e]);
            }
        });
    }

    /**
     * Runs the terminating callbacks (Laravel's terminating()) at the end of this request, classic or worker.
     * Registered from a shutdown callback, so the run comes after the cleanup the request has registered by then.
     * A kept worker application gets back the callbacks of its boot with the rest of its state; the ones a
     * request added are gone, so it is called on every request, never once per application.
     * As in Laravel the client is released first; Laravel's view provider registers callbacks, so in practice
     * every request ends that way. A failure is logged, as in deferAfterResponse(), and does not retire a worker.
     * The session is saved before, as Laravel saves it before the response: otherwise its lock would hold the
     * user's next request until the callbacks end. What they write to it is not kept, as in Laravel.
     */
    protected function scheduleTermination(): void
    {
        evo_register_shutdown(function () {
            evo_register_shutdown(function () {
                if ($this->terminatingCallbacks === []) {
                    return;
                }
                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_write_close();
                }
                $this->finishRequest();
                try {
                    $this->terminate();
                } catch (Runtime\RequestTerminated) {
                } catch (\Throwable $e) {
                    Log::error('Terminating callback failed: ' . $e->getMessage(), ['exception' => $e]);
                }
            });
        });
    }

    /**
     * Flushes the response to the client so trailing work no longer holds the connection open.
     * Detaches via *_finish_request(), on other SAPIs the trailing work simply runs after the content emission.
     */
    public function finishRequest()
    {
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        } elseif (function_exists('litespeed_finish_request')) {
            litespeed_finish_request();
        }
    }

    /**
     * Check if document's scheduled publish time passed while its stored published flag has not been updated yet.
     * Lets such pages render immediately without waiting for the DB sync (the flag flip is deferred).
     * @param array $documentObject
     * @return bool
     */
    public function isScheduledPublished($documentObject)
    {
        $pubDate = (int) ($documentObject['pub_date'] ?? 0);
        if ($pubDate === 0) {
            return false;
        }
        $timeNow = $_SERVER['REQUEST_TIME'] + $this->getConfig('server_offset_time', 0);

        return $pubDate <= $timeNow;
    }

    /**
     * @param array $documentObject
     * @return bool
     */
    public function isScheduledUnpublished($documentObject)
    {
        if ($this->checkPreview()) {
            return false;
        }
        $unpubDate = (int) ($documentObject['unpub_date'] ?? 0);
        if ($unpubDate === 0) {
            return false;
        }
        $timeNow = $_SERVER['REQUEST_TIME'] + $this->getConfig('server_offset_time', 0);

        return $unpubDate <= $timeNow;
    }

    public function checkPublishStatus()
    {
        $this->updatePubStatus();
    }

    /**
     * Final jobs.
     *
     * - cache page
     */
    public function postProcess()
    {
        // if the current document was generated, cache it!
        $cacheable = ($this->getConfig('enable_cache') && $this->documentObject['cacheable']) ? 1 : 0;
        if ($cacheable && $this->documentGenerated && $this->documentObject['type'] == 'document' && $this->documentObject['published']) {
            // invoke OnBeforeSaveWebPageCache event
            $this->invokeEvent("OnBeforeSaveWebPageCache");

            if (!empty($this->cacheKey) && is_scalar($this->cacheKey)) {
                // get and store document groups inside document object. Document groups will be used to check security on cache pages
                $docGroups = DocumentGroup::where('document', $this->documentIdentifier)->pluck('document_group')->toArray();
                // Attach Document Groups and Scripts
                if (is_array($docGroups)) {
                    $this->documentObject['__MODxDocGroups__'] = implode(",", $docGroups);
                }

                $docObjSerial = serialize($this->documentObject);
                $cacheContent = $docObjSerial . "<!--__MODxCacheSpliter__-->" . $this->documentContent;
                $page_cache_path = $this->getHashFile($this->cacheKey);
                file_put_contents($page_cache_path, "<?php die('Unauthorized access.'); ?>$cacheContent");
            }
        }

        $status = http_response_code();
        $this->invokeEvent('OnWebPageComplete', [
            'docid' => (int) $this->documentIdentifier,
            'http_status' => is_int($status) ? $status : 200,
            'from_cache' => !$this->documentGenerated,
        ]);

        // end post processing
    }

    /**
     * @param $content
     * @param string $left
     * @param string $right
     * @return array
     */
    public function getTagsFromContent($content, $left = '[+', $right = '+]')
    {
        $_ = $this->_getTagsFromContent($content, $left, $right);
        if (empty($_)) {
            return [];
        }
        foreach ($_ as $v) {
            $tags[0][] = "{$left}{$v}{$right}";
            $tags[1][] = $v;
        }

        return $tags;
    }

    /**
     * @param $content
     * @param string $left
     * @param string $right
     * @return array
     */
    public function _getTagsFromContent($content, $left = '[+', $right = '+]')
    {
        if (!Str::contains($content, $left)) {
            return [];
        }
        $spacer = md5('<<<EVO>>>');
        if ($left === '{{' && Str::contains($content, ';}}')) {
            $content = str_replace(';}}', ';}' . $spacer . '}', $content);
        }
        if ($left === '{{' && Str::contains($content, '{{}}')) {
            $content = str_replace('{{}}', sprintf('{%s{}%s}', $spacer, $spacer), $content);
        }
        if ($left === '[[' && Str::contains($content, ']]]]')) {
            $content = str_replace(']]]]', ']]' . $spacer . ']]', $content);
        }
        if ($left === '[[' && Str::contains($content, ']]]')) {
            $content = str_replace(']]]', ']' . $spacer . ']]', $content);
        }

        $pos['<![CDATA['] = strpos($content, '<![CDATA[');
        $pos[']]>'] = strpos($content, ']]>');

        if ($pos['<![CDATA['] !== false && $pos[']]>'] !== false) {
            $content = substr($content, 0, $pos['<![CDATA[']) . substr($content, $pos[']]>'] + 3);
        }

        $lp = explode($left, $content);
        $piece = [];
        foreach ($lp as $lc => $lv) {
            if ($lc !== 0) {
                $piece[] = $left;
            }
            if (!Str::contains($lv, $right)) {
                $piece[] = $lv;
            } else {
                $rp = explode($right, $lv);
                foreach ($rp as $rc => $rv) {
                    if ($rc !== 0) {
                        $piece[] = $right;
                    }
                    $piece[] = $rv;
                }
            }
        }
        $lc = 0;
        $rc = 0;
        $fetch = '';
        $tags = [];
        foreach ($piece as $v) {
            if ($v === $left) {
                if (0 < $lc) {
                    $fetch .= $left;
                }
                $lc++;
            } elseif ($v === $right) {
                if ($lc === 0) {
                    continue;
                }
                $rc++;
                if ($lc === $rc) {
                    // #1200 Enable modifiers in Wayfinder - add nested placeholders to $tags like for $fetch = "phx:input=`[+wf.linktext+]`:test"
                    if ($this->config['enable_filter'] == 1 or class_exists('PHxParser')) {
                        if (Str::contains($fetch, $left)) {
                            $nested = $this->_getTagsFromContent($fetch, $left, $right);
                            foreach ($nested as $tag) {
                                if (!in_array($tag, $tags)) {
                                    $tags[] = $tag;
                                }
                            }
                        }
                    }

                    if (!in_array($fetch, $tags)) {  // Avoid double Matches
                        $tags[] = $fetch; // Fetch
                    }
                    $fetch = ''; // and reset
                    $lc = 0;
                    $rc = 0;
                } else {
                    $fetch .= $right;
                }
            } else {
                if (0 < $lc) {
                    $fetch .= $v;
                } else {
                    continue;
                }
            }
        }
        foreach ($tags as $i => $tag) {
            if (Str::contains($tag, $spacer)) {
                $tags[$i] = str_replace($spacer, '', $tag);
            }
        }

        return $tags;
    }

    /**
     * Merge content fields and TVs
     *
     * @param $content
     * @param bool $ph
     * @return string
     * @internal param string $template
     */
    public function mergeDocumentContent($content, $ph = false)
    {
        if ($this->getConfig('enable_at_syntax')) {
            if (stripos($content, '<@LITERAL>') !== false) {
                $content = $this->escapeLiteralTagsContent($content);
            }
        }
        if (!Str::contains($content, '[*')) {
            return $content;
        }
        if (!isset($this->documentIdentifier)) {
            return $content;
        }
        if (!isset($this->documentObject) || empty($this->documentObject)) {
            return $content;
        }

        if (!$ph) {
            $ph = $this->documentObject;
        }

        $matches = $this->getTagsFromContent($content, '[*', '*]');
        if (!$matches) {
            return $content;
        }

        foreach ($matches[1] as $i => $key) {
            if (Str::contains($key, '[+')) {
                continue;
            } // Allow chunk {{chunk?&param=`xxx`}} with [*tv_name_[+param+]*] as content
            if (strpos($key, '#') === 0) {
                $key = substr($key, 1);
            } // remove # for QuickEdit format

            [$key, $modifiers] = $this->splitKeyAndFilter($key);
            if (Str::contains($key, '@')) {
                [$key, $context] = explode('@', $key, 2);
            } else {
                $context = false;
            }

            // if(!isset($ph[$key]) && !$context) continue; // #1218 TVs/PHs will not be rendered if custom_meta_title is not assigned to template like [*custom_meta_title:ne:then=`[*custom_meta_title*]`:else=`[*pagetitle*]`*]
            if ($context) {
                $value = $this->_contextValue("{$key}@{$context}", $this->documentObject['parent']);
            } else {
                $value = $ph[$key] ?? '';
            }

            if (is_array($value)) {
                $value = getTVDisplayFormat($value[0], $value[1], $value[2], $value[3], $value[4]);
            }

            $s = &$matches[0][$i];
            if ($modifiers !== false) {
                $value = $this->applyFilter($value, $modifiers, $key);
            }

            if ($this->isHtmlCommentNeeded('tvs')) {
                $value = "<!-- tv $key\n-->" . $value . "<!--\n/tv $key -->";
            }

            if (Str::contains($content, $s)) {
                $content = str_replace($s, $value, $content);
            } elseif ($this->debug) {
                $this->addLog('mergeDocumentContent parse error', $_SERVER['REQUEST_URI'] . $s, 2);
            }
        }

        return $content;
    }

    /**
     * @param $key
     * @param bool|int $parent
     * @return bool|mixed|string
     */
    public function _contextValue($key, $parent = false)
    {
        if (preg_match('/@\d+\/u/', $key)) {
            $key = str_replace(['@', '/u'], ['@u(', ')'], $key);
        }
        [$key, $str] = explode('@', $key, 2);

        if (Str::contains($str, '(')) {
            [$context, $option] = explode('(', $str, 2);
        } else {
            [$context, $option] = [$str, false];
        }

        if ($option) {
            $option = trim($option, ')(\'"`');
        }

        switch (strtolower($context)) {
            case 'site_start':
                $docid = $this->getConfig('site_start');
                break;
            case 'parent':
            case 'p':
                $docid = $parent;
                if ($docid == 0) {
                    $docid = $this->getConfig('site_start');
                }
                break;
            case 'ultimateparent':
            case 'uparent':
            case 'up':
            case 'u':
                if (Str::contains($str, '(')) {
                    $top = substr($str, strpos($str, '('));
                    $top = trim($top, '()"\'');
                } else {
                    $top = 0;
                }
                $docid = $this->getUltimateParentId($this->documentIdentifier, $top);
                break;
            case 'alias':
                $str = substr($str, strpos($str, '('));
                $str = trim($str, '()"\'');
                $docid = UrlProcessor::getIdFromAlias($str);
                break;
            case 'prev':
                if (!$option) {
                    $option = 'menuindex,ASC';
                } elseif (!Str::contains($option, ',')) {
                    $option .= ',ASC';
                }
                [$by, $dir] = explode(',', $option, 2);
                $children = $this->getActiveChildren($parent, $by, $dir);
                $find = false;
                $prev = false;
                foreach ($children as $row) {
                    if ($row['id'] == $this->documentIdentifier) {
                        $find = true;
                        break;
                    }
                    $prev = $row;
                }
                if ($find) {
                    if (isset($prev[$key])) {
                        return $prev[$key];
                    }
                    $docid = $prev['id'];
                } else {
                    $docid = '';
                }
                break;
            case 'next':
                if (!$option) {
                    $option = 'menuindex,ASC';
                } elseif (!Str::contains($option, ',')) {
                    $option .= ',ASC';
                }
                [$by, $dir] = explode(',', $option, 2);
                $children = $this->getActiveChildren($parent, $by, $dir);
                $find = false;
                $next = false;
                foreach ($children as $row) {
                    if ($find) {
                        $next = $row;
                        break;
                    }
                    if ($row['id'] == $this->documentIdentifier) {
                        $find = true;
                    }
                }
                if ($find) {
                    if (isset($next[$key])) {
                        return $next[$key];
                    }
                    $docid = $next['id'];
                } else {
                    $docid = '';
                }
                break;
            default:
                $docid = $str;
        }
        if (preg_match('@^[1-9]\d*$@', $docid)) {
            $this->setSystemCacheKey('');
            $value = $this->getField($key, $docid);
        } else {
            $value = '';
        }

        return $value;
    }

    /**
     * Merge system settings
     *
     * @param $content
     * @param bool|array $ph
     * @return string
     * @internal param string $template
     */
    public function mergeSettingsContent($content, $ph = false)
    {
        if ($this->getConfig('enable_at_syntax')) {
            if (stripos($content, '<@LITERAL>') !== false) {
                $content = $this->escapeLiteralTagsContent($content);
            }
        }
        if (!Str::contains($content, '[(')) {
            return $content;
        }

        if (empty($ph)) {

            $ph = array_merge(
                $this->allConfig(),
                [
                    'base_url' => EVO_BASE_URL,
                    'base_path' => EVO_BASE_PATH,
                    'site_url' => EVO_SITE_URL,
                    'valid_hostnames' => EVO_SITE_HOSTNAMES,
                    'site_manager_url' => EVO_MANAGER_URL,
                    'site_manager_path' => EVO_MANAGER_PATH
                ]
            );
        }

        $matches = $this->getTagsFromContent($content, '[(', ')]');
        if (empty($matches)) {
            return $content;
        }

        foreach ($matches[1] as $i => $key) {
            [$key, $modifiers] = $this->splitKeyAndFilter($key);

            if (isset($ph[$key])) {
                $value = $ph[$key];
            } else {
                continue;
            }

            if ($modifiers !== false) {
                $value = $this->applyFilter($value, $modifiers, $key);
            }
            $s = &$matches[0][$i];
            if (Str::contains($content, $s)) {
                $content = str_replace($s, $value, $content);
            } elseif ($this->debug) {
                $this->addLog('mergeSettingsContent parse error', $_SERVER['REQUEST_URI'] . $s, 2);
            }
        }

        return $content;
    }

    /**
     * Merge chunks
     *
     * @param string $content
     * @param bool|array $ph
     * @return string
     */
    public function mergeChunkContent($content, $ph = false)
    {
        if ($this->getConfig('enable_at_syntax')) {
            if (Str::contains($content, '{{ ')) {
                $content = str_replace(['{{ ', ' }}'], ['\{\{ ', ' \}\}'], $content);
            }
            if (stripos($content, '<@LITERAL>') !== false) {
                $content = $this->escapeLiteralTagsContent($content);
            }
        }
        if (!Str::contains($content, '{{')) {
            return $content;
        }

        if (empty($ph)) {
            $ph = $this->chunkCache;
        }

        $matches = $this->getTagsFromContent($content, '{{', '}}');
        if (empty($matches)) {
            return $content;
        }

        foreach ($matches[1] as $i => $key) {
            $snip_call = $this->_split_snip_call($key);
            $key = $snip_call['name'];
            $params = $this->getParamsFromString($snip_call['params']);

            [$key, $modifiers] = $this->splitKeyAndFilter($key);

            if (!isset($ph[$key])) {
                $ph[$key] = $this->getChunk($key);
            }
            $value = $ph[$key];

            if ($value === null && !stripos('[', $key)) {
                continue;
            }

            $value = $this->parseText($value, $params); // parse local scope placeholers for ConditionalTags
            $value = $this->mergePlaceholderContent($value, $params);  // parse page global placeholers
            if ($this->getConfig('enable_at_syntax')) {
                $value = $this->mergeConditionalTagsContent($value);
            }
            $value = $this->mergeDocumentContent($value);
            $value = $this->mergeSettingsContent($value);
            $value = $this->mergeChunkContent($value);

            if ($modifiers !== false) {
                $value = $this->applyFilter($value, $modifiers, $key);
            }

            if ($this->isHtmlCommentNeeded('chunks')) {
                $value = "<!-- chunk $key\n-->" . $value . "<!--\n/chunk $key -->";
            }

            $s = &$matches[0][$i];
            if (Str::contains($content, $s)) {
                $content = str_replace($s, $value, $content);
            } elseif ($this->debug) {
                $this->addLog('mergeChunkContent parse error', $_SERVER['REQUEST_URI'] . $s, 2);
            }
        }

        return $content;
    }

    /**
     * Merge placeholder values
     *
     * @param string $content
     * @param bool|array $ph
     * @return string
     */
    public function mergePlaceholderContent($content, $ph = false)
    {

        if ($this->getConfig('enable_at_syntax')) {
            if (stripos($content, '<@LITERAL>') !== false) {
                $content = $this->escapeLiteralTagsContent($content);
            }
        }
        if (!Str::contains($content, '[+')) {
            return $content;
        }

        if (empty($ph)) {
            $ph = $this->placeholders;
        }

        if ($this->getConfig('enable_at_syntax')) {
            $content = $this->mergeConditionalTagsContent($content);
        }

        $content = $this->mergeDocumentContent($content);
        $content = $this->mergeSettingsContent($content);
        $matches = $this->getTagsFromContent($content, '[+', '+]');
        if (empty($matches)) {
            return $content;
        }
        foreach ($matches[1] as $i => $key) {

            [$key, $modifiers] = $this->splitKeyAndFilter($key);

            if (isset($ph[$key])) {
                $value = $ph[$key];
            } elseif ($key === 'phx') {
                $value = '';
            } else {
                continue;
            }

            if ($modifiers !== false) {
                $modifiers = $this->mergePlaceholderContent($modifiers);
                $value = $this->applyFilter($value, $modifiers, $key);
            }
            $s = &$matches[0][$i];
            if (Str::contains($content, $s)) {
                $content = str_replace($s, $value, $content);
            } elseif ($this->debug) {
                $this->addLog('mergePlaceholderContent parse error', $_SERVER['REQUEST_URI'] . $s, 2);
            }
        }

        return $content;
    }

    /**
     * @param $content
     * @param string $iftag
     * @param string $elseiftag
     * @param string $elsetag
     * @param string $endiftag
     * @return mixed|string
     */
    public function mergeConditionalTagsContent(
        $content,
        $iftag = '<@IF:',
        $elseiftag = '<@ELSEIF:',
        $elsetag = '<@ELSE>',
        $endiftag = '<@ENDIF>'
    )
    {
        if (Str::contains($content, '@IF')) {
            $content = $this->_prepareCTag($content, $iftag, $elseiftag, $elsetag, $endiftag);
        }

        if (!Str::contains($content, $iftag)) {
            return $content;
        }

        $sp = '#' . md5('ConditionalTags' . $_SERVER['REQUEST_TIME']) . '#';
        $content = str_replace(
            ['<?php', '<?=', '<?', '?>'],
            ["{$sp}h", "{$sp}p", "{$sp}s", "{$sp}e"],
            $content
        );

        // The command is handed to _parseCTagCMD() by index instead of being quoted into the
        // generated source. Escaping it was never sufficient: a backslash in front of the quote
        // consumed the escape and let the rest of the command close the string literal and run as
        // PHP. Passing a reference removes the concatenation, so there is nothing left to escape.
        $ctagOffset = count($this->ctagCmds);

        $pieces = explode('<@IF:', $content);
        foreach ($pieces as $i => $split) {
            if ($i === 0) {
                $content = $split;
                continue;
            }
            [$cmd, $text] = explode('>', $split, 2);
            $index = array_push($this->ctagCmds, $cmd) - 1;
            $content .= '<?php if($this->_parseCTagCMD($this->ctagCmds[' . $index . '])): ?>';
            $content .= $text;
        }
        $pieces = explode('<@ELSEIF:', $content);
        foreach ($pieces as $i => $split) {
            if ($i === 0) {
                $content = $split;
                continue;
            }
            [$cmd, $text] = explode('>', $split, 2);
            $index = array_push($this->ctagCmds, $cmd) - 1;
            $content .= '<?php elseif($this->_parseCTagCMD($this->ctagCmds[' . $index . '])): ?>';
            $content .= $text;
        }

        $content = str_replace(['<@ELSE>', '<@ENDIF>'], ['<?php else:?>', '<?php endif;?>'], $content);
        ob_start();
        try {
            eval ('?>' . $content);
        } finally {
            $content = ob_get_clean();
            // A nested parse has already trimmed its own entries, so the indices baked into the
            // source above stayed valid for the whole eval.
            array_splice($this->ctagCmds, $ctagOffset);
        }
        $content = str_replace(
            ["{$sp}h", "{$sp}p", "{$sp}s", "{$sp}e"],
            ['<?php', '<?=', '<?', '?>'],
            $content
        );

        return $content;
    }

    /**
     * @param $content
     * @param string $iftag
     * @param string $elseiftag
     * @param string $elsetag
     * @param string $endiftag
     * @return mixed
     */
    private function _prepareCTag(
        $content,
        $iftag = '<@IF:',
        $elseiftag = '<@ELSEIF:',
        $elsetag = '<@ELSE>',
        $endiftag = '<@ENDIF>'
    )
    {
        if (Str::contains($content, '<!--@IF ')) {
            $content = str_replace('<!--@IF ', $iftag, $content);
        } // for jp
        if (Str::contains($content, '<!--@IF:')) {
            $content = str_replace('<!--@IF:', $iftag, $content);
        }
        if (!Str::contains($content, $iftag)) {
            return $content;
        }
        if (Str::contains($content, '<!--@ELSEIF:')) {
            $content = str_replace('<!--@ELSEIF:', $elseiftag, $content);
        } // for jp
        if (Str::contains($content, '<!--@ELSE-->')) {
            $content = str_replace('<!--@ELSE-->', $elsetag, $content);
        }  // for jp
        if (Str::contains($content, '<!--@ENDIF-->')) {
            $content = str_replace('<!--@ENDIF-->', $endiftag, $content);
        }    // for jp
        if (Str::contains($content, '<@ENDIF-->')) {
            $content = str_replace('<@ENDIF-->', $endiftag, $content);
        }
        $tags = [$iftag, $elseiftag, $elsetag, $endiftag];
        $content = str_ireplace($tags, $tags, $content); // Change to capital letters

        return $content;
    }

    /**
     * @return string
     */
    public function getSystemCacheKey(): string
    {
        return $this->systemCacheKey;
    }

    /**
     * @param  string  $systemCacheKey
     */
    public function setSystemCacheKey(string $systemCacheKey): void
    {
        $this->systemCacheKey = $systemCacheKey;
    }

    /**
     * @param $cmd
     * @return mixed|string
     */
    private function _parseCTagCMD($cmd)
    {
        $cmd = trim($cmd);
        $reverse = strpos($cmd, '!') === 0 ? true : false;
        if ($reverse) {
            $cmd = ltrim($cmd, '!');
        }
        if (Str::contains($cmd, '[!')) {
            $cmd = str_replace(['[!', '!]'], ['[[', ']]'], $cmd);
        }
        $safe = 0;
        while ($safe < 20) {
            $bt = md5($cmd);
            if (Str::contains($cmd, '[*')) {
                $cmd = $this->mergeDocumentContent($cmd);
            }
            if (Str::contains($cmd, '[(')) {
                $cmd = $this->mergeSettingsContent($cmd);
            }
            if (Str::contains($cmd, '{{')) {
                $cmd = $this->mergeChunkContent($cmd);
            }
            if (Str::contains($cmd, '[[')) {
                $cmd = $this->evalSnippets($cmd);
            }
            if (Str::contains($cmd, '[+') && !Str::contains($cmd, '[[')) {
                $cmd = $this->mergePlaceholderContent($cmd);
            }
            if ($bt === md5($cmd)) {
                break;
            }
            $safe++;
        }
        $cmd = ltrim($cmd);
        $cmd = rtrim($cmd, '-');
        $cmd = str_ireplace([' and ', ' or '], ['&&', '||'], $cmd);

        if (!preg_match('@^\d*$@', $cmd) && preg_match('@^[0-9<= \-\+\*/\(\)%!&|]*$@', $cmd)) {
            $cmd = eval ("return {$cmd};");
        } else {
            $_ = explode(',', '[*,[(,{{,[[,[!,[+');
            foreach ($_ as $left) {
                if (Str::contains($cmd, $left)) {
                    $cmd = 0;
                    break;
                }
            }
        }
        $cmd = trim($cmd);
        if (!preg_match('@^\d+$@', $cmd)) {
            $cmd = empty($cmd) ? 0 : 1;
        } elseif ($cmd <= 0) {
            $cmd = 0;
        }

        if ($reverse) {
            $cmd = !$cmd;
        }

        return $cmd;
    }

    /**
     * Remove Comment-Tags from output like <!--@- Comment -@-->
     * @param $content
     * @param string $left
     * @param string $right
     * @return mixed
     */
    function ignoreCommentedTagsContent($content, $left = '<!--@-', $right = '-@-->')
    {
        if (!Str::contains($content, $left)) {
            return $content;
        }

        $matches = $this->getTagsFromContent($content, $left, $right);
        if (!empty($matches)) {
            foreach ($matches[0] as $i => $v) {
                $addBreakMatches[$i] = $v . "\n";
            }
            $content = str_replace($addBreakMatches, '', $content);
            if (Str::contains($content, $left)) {
                $content = str_replace($matches[0], '', $content);
            }
        }

        return $content;
    }

    /**
     * @param $content
     * @param string $left
     * @param string $right
     * @return mixed
     */
    public function escapeLiteralTagsContent($content, $left = '<@LITERAL>', $right = '<@ENDLITERAL>')
    {
        if (stripos($content, $left) === false) {
            return $content;
        }

        $matches = $this->getTagsFromContent($content, $left, $right);
        if (empty($matches)) {
            return $content;
        }

        [$sTags, $rTags] = $this->getTagsForEscape();
        foreach ($matches[1] as $i => $v) {
            $v = str_ireplace($sTags, $rTags, $v);
            $s = &$matches[0][$i];
            if (Str::contains($content, $s)) {
                $content = str_replace($s, $v, $content);
            } elseif ($this->debug) {
                $this->addLog('ignoreCommentedTagsContent parse error', $_SERVER['REQUEST_URI'] . $s, 2);
            }
        }

        return $content;
    }

    /**
     * Detect PHP error according to Evolution CMS error level
     *
     * @param integer $error PHP error level
     * @return boolean Error detected
     */

    public function detectError($error)
    {
        $detected = false;
        if ($this->getConfig('error_reporting') === 199 && $error) {
            $detected = true;
        } elseif ($this->getConfig('error_reporting') === 99 && ($error & ~E_USER_DEPRECATED)) {
            $detected = true;
        } elseif ($this->getConfig('error_reporting') === 2 && ($error & ~E_NOTICE & ~E_USER_DEPRECATED)) {
            $detected = true;
        } elseif ($this->getConfig('error_reporting') === 1 && ($error & ~E_NOTICE & ~E_DEPRECATED)) {
            $detected = true;
        }

        return $detected;
    }

    /**
     * Run a plugin
     *
     * @param string $pluginCode Code to run
     * @param array $params
     */
    public function evalPlugin($pluginCode, $params)
    {
        $modx = &$this;
        if (!is_object($modx->event)) {
            $modx->event = new \stdClass();
        }
        $modx->event->params = &$params; // store params inside event object
        if (is_array($params)) {
            extract($params, EXTR_SKIP);
        }
        // error_get_last() below must only see what the plugin raised, not an earlier (even @-suppressed) warning.
        error_clear_last();
        ob_start();
        try {
            eval($pluginCode);
        } catch (\Error $e) {
            if ($e instanceof \EvolutionCMS\Runtime\RequestTerminated) {
                throw $e;
            }
            ob_end_clean();
            $pluginName = $modx->event->activePlugin;
            SitePlugin::where('name', $pluginName)->update(['disabled' => 1]);
            unset($modx->pluginCache[$pluginName], $modx->pluginCache[$pluginName . 'Props']);
            $errMsg = sprintf(
                'Plugin "%s" caused a fatal Error and has been disabled: [%s] %s in %s on line %d',
                $pluginName,
                get_class($e),
                $e->getMessage(),
                $e->getFile(),
                $e->getLine()
            );
            $modx->logEvent(0, 3, $errMsg, 'Plugin: ' . $pluginName);
            if ($modx->isBackend()) {
                $modx->event->alert($errMsg);
            }
            $modx->event->params = [];
            return;
        }
        $msg = ob_get_clean();
        $error_info = error_get_last();

        if ((0 < $this->getConfig('error_reporting')) && $msg && $error_info !== null && $this->detectError($error_info['type'])) {
            $msg = ($msg === false) ? 'ob_get_contents() error' : $msg;
            $this->getService('ExceptionHandler')->messageQuit(
                'PHP Parse Error',
                '',
                true,
                $error_info['type'],
                $error_info['file'],
                'Plugin',
                $error_info['message'],
                $error_info['line'],
                $msg
            );
            if ($this->isBackend()) {
                $this->event->alert('An error occurred while loading. Please see the event log for more information.<p>' . $msg . '</p>');
            }
        } else {
            echo $msg;
        }
        $modx->event->params = [];
    }

    /**
     * Run a snippet
     *
     * @param $phpcode
     * @param array $params
     * @return string
     * @internal param string $snippet Code to run
     */
    public function evalSnippet($phpcode, $params)
    {
        $modx = &$this;
        /*
        if(isset($params) && is_array($params)) {
            foreach($params as $k=>$v) {
                $v = strtolower($v);
                if($v==='false')    $params[$k] = false;
                elseif($v==='true') $params[$k] = true;
            }
        }*/
        if (!is_object($modx->event)) {
            $modx->event = new \stdClass();
        }
        $modx->event->params = &$params; // store params inside event object
        if (is_array($params)) {
            extract($params, EXTR_SKIP);
        }
        // error_get_last() below must only see what the snippet raised, not an earlier (even @-suppressed) warning.
        error_clear_last();
        ob_start();
        if (is_scalar($phpcode) && Str::contains($phpcode, ';')) {
            if (substr($phpcode, 0, 5) === '<?php') {
                $phpcode = substr($phpcode, 5);
            }
            $return = eval ($phpcode);
        } elseif (!empty($phpcode) && !is_bool($phpcode)) {
            $return = call_user_func_array($phpcode, [$params]);
        } else {
            $return = '';
        }
        $echo = ob_get_clean();
        $error_info = error_get_last();
        if ((0 < $this->getConfig('error_reporting')) && $error_info !== null && $this->detectError($error_info['type'])) {
            $echo = ($echo === false) ? 'ob_get_contents() error' : $echo;
            $this->getService('ExceptionHandler')->messageQuit(
                'PHP Parse Error',
                '',
                true,
                $error_info['type'],
                $error_info['file'],
                'Snippet',
                $error_info['message'],
                $error_info['line'],
                $echo
            );
            if ($this->isBackend()) {
                $this->event->alert(
                    'An error occurred while loading. Please see the event log for more information' .
                    '<p>' . $echo . $return . '</p>'
                );
            }
        }
        $modx->event->params = [];
        if (is_array($return) || is_object($return)) {
            return $return;
        }

        return $echo . $return;
    }

    /**
     * Run snippets as per the tags in $documentSource and replace the tags with the returned values.
     *
     * @param $content
     * @return string
     * @internal param string $documentSource
     */
    public function evalSnippets($content)
    {
        if (!Str::contains($content, '[[')) {
            return $content;
        }

        $matches = $this->getTagsFromContent($content, '[[', ']]');

        if (empty($matches)) {
            return $content;
        }

        $this->snipLapCount++;
        if ($this->dumpSnippets) {
            $this->snippetsCode .= '<fieldset><legend><b style="color: #821517;">PARSE PASS ' . $this->snipLapCount . '</b></legend><p>The following snippets (if any) were parsed during this pass.</p>';
        }

        foreach ($matches[1] as $i => $call) {
            $s = &$matches[0][$i];
            if (substr($call, 0, 2) === '$_') {
                if (!Str::contains($content, '_PHX_INTERNAL_')) {
                    $value = $this->_getSGVar($call);
                } else {
                    $value = $s;
                }
                if (Str::contains($content, $s)) {
                    $content = str_replace($s, $value, $content);
                } elseif ($this->debug) {
                    $this->addLog('evalSnippetsSGVar parse error', $_SERVER['REQUEST_URI'] . $s, 2);
                }
                continue;
            }
            $value = $this->_get_snip_result($call);

            if (Str::contains($content, $s)) {
                if (is_null($value)) {
                    $value = '';
                }
                $content = str_replace($s, $value, $content);
            } elseif ($this->debug) {
                $this->addLog('evalSnippets parse error', $_SERVER['REQUEST_URI'] . $s, 2);
            }
        }

        if ($this->dumpSnippets) {
            $this->snippetsCode .= '</fieldset><br />';
        }

        return $content;
    }

    /**
     * @param $value
     * @return mixed|string
     */
    public function _getSGVar($value)
    { // Get super globals
        $key = $value;
        $_ = $this->getConfig('enable_filter');
        $this->setConfig('enable_filter', 1);
        [$key, $modifiers] = $this->splitKeyAndFilter($key);
        $this->setConfig('enable_filter', $_);
        $key = str_replace(['(', ')'], ["['", "']"], $key);
        $key = rtrim($key, ';');

        // The superglobal is read by walking the array, not by evaluating the tag. eval() only
        // looked safe here because `(` and `)` were rewritten away, but PHP's backtick operator
        // needs no parentheses, so `[[$_SERVER . `id` ]]` reached the shell.
        $value = $this->resolveSGVar($key);

        if ($modifiers !== false) {
            $value = $this->applyFilter($value, $modifiers, $key);
        }

        return $value;
    }

    /**
     * Read one superglobal entry named by a parser tag.
     *
     * Accepts `$_GET(key)` and `$_GET['key']` (the former is rewritten into the latter by the
     * caller), nested to any depth, plus the bare `$_SERVER` form that dumps the whole array.
     * Anything else - arithmetic, concatenation, backticks - is refused rather than evaluated.
     *
     * @param string $key
     * @return mixed
     * @since 3.5.8
     */
    private function resolveSGVar($key)
    {
        if (!preg_match('@^\$_(GET|POST|SESSION|COOKIE|REQUEST|SERVER|FILES|ENV)@', $key, $matches)) {
            return '';
        }

        $path = [];
        $rest = substr($key, strlen($matches[0]));
        while ($rest !== '' && $rest !== false) {
            if (!preg_match('@^\[\s*([\'"]?)([^\[\]\'"]*)\1\s*\]@', $rest, $accessor)) {
                // Trailing characters that are not an array access: refuse the whole tag.
                return '';
            }
            $path[] = $accessor[2];
            $rest = substr($rest, strlen($accessor[0]));
        }

        $container = $this->getSuperGlobal($matches[1]);

        if ($path === []) {
            return count($container) > 0 ? print_r($container, true) : '';
        }

        $cursor = $container;
        foreach ($path as $segment) {
            if (!is_array($cursor) || !array_key_exists($segment, $cursor)) {
                return '';
            }
            $cursor = $cursor[$segment];
        }

        return $cursor;
    }

    /**
     * @param string $name
     * @return array
     * @since 3.5.8
     */
    private function getSuperGlobal($name)
    {
        switch ($name) {
            case 'GET':
                return $_GET;
            case 'POST':
                return $_POST;
            case 'COOKIE':
                return $_COOKIE;
            case 'REQUEST':
                return $_REQUEST;
            case 'SERVER':
                return $_SERVER;
            case 'FILES':
                return $_FILES;
            case 'ENV':
                return $_ENV;
            case 'SESSION':
                $session = isset($_SESSION) && is_array($_SESSION) ? $_SESSION : [];
                unset($session['mgrFormValues'], $session['token']);

                return $session;
        }

        return [];
    }

    /**
     * @param $piece
     * @return null|string
     */
    private function _get_snip_result($piece)
    {
        if (ltrim($piece) !== $piece) {
            return '';
        }

        $eventtime = $this->dumpSnippets ? $this->getMicroTime() : 0;

        $snip_call = $this->_split_snip_call($piece);
        $key = $snip_call['name'];

        [$key, $modifiers] = $this->splitKeyAndFilter($key);
        $snip_call['name'] = $key;
        $snippetObject = $this->getSnippetObject($key);
        if ($snippetObject['content'] === null) {
            return null;
        }

        $this->currentSnippet = $snippetObject['name'];

        // current params
        $params = $this->getParamsFromString($snip_call['params']);

        if (!isset($snippetObject['properties'])) {
            $snippetObject['properties'] = [];
        }
        $default_params = $this->parseProperties($snippetObject['properties'], $this->currentSnippet, 'snippet');
        $params = array_merge($default_params, $params);

        $value = $this->evalSnippet($snippetObject['content'], $params);
        $this->currentSnippet = '';
        if ($modifiers !== false) {
            $value = $this->applyFilter($value, $modifiers, $key);
        }

        if ($this->isHtmlCommentNeeded('snippets')) {
            $value = '<!-- snippet ' . str_replace('-->', '-- >',
            $this->isHtmlCommentNeeded('snippetParams') ? $piece : '')
                . "\n-->$value<!--\n/snippet {$snippetObject['name']} -->";
        }

        if ($this->dumpSnippets) {
            $eventtime = $this->getMicroTime() - $eventtime;
            $eventtime = sprintf('%2.2f ms', $eventtime * 1000);
            $code = str_replace("\t", '  ', $this->getPhpCompat()->htmlspecialchars($value));
            $piece = str_replace("\t", '  ', $this->getPhpCompat()->htmlspecialchars($piece));
            $print_r_params = str_replace("\t", '  ',
                $this->getPhpCompat()->htmlspecialchars('$modx->event->params = ' . print_r($params, true)));
            $this->snippetsCode .= '<fieldset style="margin:1em;"><legend><b>' . $snippetObject['name'] . '</b>(' . $eventtime . ')</legend><pre style="white-space: pre-wrap;background-color:#fff;width:90%%;">[[' . $piece . ']]</pre><pre style="white-space: pre-wrap;background-color:#fff;width:90%%;">' . $print_r_params . '</pre><pre style="white-space: pre-wrap;background-color:#fff;width:90%%;">' . $code . '</pre></fieldset>';

            $this->snippetsTime[] = ['sname' => $key, 'time' => $eventtime];
        }

        return $value;
    }

    /**
     * @param string $string
     * @return array
     */
    public function getParamsFromString($string = '')
    {
        if (empty($string)) {
            return [];
        }

        if (Str::contains($string, '&_PHX_INTERNAL_')) {
            $string = str_replace(
                ['&_PHX_INTERNAL_091_&', '&_PHX_INTERNAL_093_&']
                , ['[', ']']
                , $string
            );
        }

        $_ = $this->documentOutput;
        $this->documentOutput = $string;
        $this->invokeEvent('OnBeforeParseParams');
        $string = $this->documentOutput;
        $this->documentOutput = $_;

        $_tmp = $string;
        $_tmp = ltrim($_tmp, '?&');
        $temp_params = [];
        $key = '';
        $value = null;
        while ($_tmp !== '') {
            $bt = $_tmp;
            $char = substr($_tmp, 0, 1);
            $_tmp = substr($_tmp, 1);

            if ($char === '=') {
                $_tmp = trim($_tmp);
                $delim = substr($_tmp, 0, 1);
                if (in_array($delim, ['"', "'", '`'])) {
                    $null = null;
                    //list(, $value, $_tmp)
                    [$null, $value, $_tmp] = explode($delim, $_tmp, 3);
                    unset($null);

                    if (strpos(trim($_tmp), '//') === 0) {
                        $_tmp = strstr(trim($_tmp), "\n");
                    }
                    $i = 0;
                    while ($delim === '`' && substr(trim($_tmp), 0, 1) !== '&' && 1 < substr_count($_tmp, '`')) {
                        [$inner, $outer, $_tmp] = explode('`', $_tmp, 3);
                        $value .= "`{$inner}`{$outer}";
                        $i++;
                        if (100 < $i) {
                            evo_exit('The nest of values are hard to read. Please use three different quotes.');
                        }
                    }
                    if ($i && $delim === '`') {
                        $value = rtrim($value, '`');
                    }
                } elseif (Str::contains($_tmp, '&')) {
                    [$value, $_tmp] = explode('&', $_tmp, 2);
                    $value = trim($value);
                } else {
                    $value = $_tmp;
                    $_tmp = '';
                }
            } elseif ($char === '&') {
                if (trim($key) !== '') {
                    $value = '1';
                } else {
                    continue;
                }
            } elseif ($_tmp === '') {
                $key .= $char;
                $value = '1';
            } elseif ($key !== '' || trim($char) !== '') {
                $key .= $char;
            }

            if (isset($value) && $value !== null) {
                if (Str::contains($key, 'amp;')) {
                    $key = str_replace('amp;', '', $key);
                }
                $key = trim($key);
                if (Str::contains($value, '[!')) {
                    $value = str_replace(['[!', '!]'], ['[[', ']]'], $value);
                }
                $value = $this->mergeDocumentContent($value);
                $value = $this->mergeSettingsContent($value);
                $value = $this->mergeChunkContent($value);
                $value = $this->evalSnippets($value);
                if (strpos($value, '@CODE:') !== 0) {
                    $value = $this->mergePlaceholderContent($value);
                }

                $temp_params[][$key] = $value;

                $key = '';
                $value = null;

                $_tmp = ltrim($_tmp, " ,\t");
                if (strpos($_tmp, '//') === 0) {
                    $_tmp = strstr($_tmp, "\n");
                }
            }

            if ($_tmp === $bt) {
                $key = trim($key);
                if ($key !== '') {
                    $temp_params[][$key] = '';
                }
                break;
            }
        }

        foreach ($temp_params as $p) {
            $k = key($p);
            if (substr($k, -2) === '[]') {
                $k = substr($k, 0, -2);
                $params[$k][] = current($p);
            } elseif (Str::contains($k, '[') && substr($k, -1) === ']') {
                [$k, $subk] = explode('[', $k, 2);
                $subk = substr($subk, 0, -1);
                $params[$k][$subk] = current($p);
            } else {
                $params[$k] = current($p);
            }
        }

        return $params;
    }

    /**
     * @param $str
     * @return bool|int
     */
    public function _getSplitPosition($str)
    {
        $closeOpt = false;
        $maybePos = false;
        $inFilter = false;
        $pos = false;
        $total = strlen($str);
        for ($i = 0; $i < $total; $i++) {
            $c = substr($str, $i, 1);
            $cc = substr($str, $i, 2);
            if (!$inFilter) {
                if ($c === ':') {
                    $inFilter = true;
                } elseif ($c === '?') {
                    $pos = $i;
                } elseif ($c === ' ') {
                    $maybePos = $i;
                } elseif ($c === '&' && $maybePos) {
                    $pos = $maybePos;
                } elseif ($c === "\n") {
                    $pos = $i;
                } else {
                    $pos = false;
                }
            } else {
                if ($cc == $closeOpt) {
                    $closeOpt = false;
                } elseif ($c == $closeOpt) {
                    $closeOpt = false;
                } elseif ($closeOpt) {
                    continue;
                } elseif ($cc === "('") {
                    $closeOpt = "')";
                } elseif ($cc === '("') {
                    $closeOpt = '")';
                } elseif ($cc === '(`') {
                    $closeOpt = '`)';
                } elseif ($c === '(') {
                    $closeOpt = ')';
                } elseif ($c === '?') {
                    $pos = $i;
                } elseif ($c === ' ' && !Str::contains($str, '?')) {
                    $pos = $i;
                } else {
                    $pos = false;
                }
            }
            if ($pos) {
                break;
            }
        }

        return $pos;
    }

    /**
     * @param $call
     * @return mixed
     */
    private function _split_snip_call($call)
    {
        $spacer = md5('dummy');
        if (Str::contains($call, ']]>')) {
            $call = str_replace(']]>', "]{$spacer}]>", $call);
        }

        $splitPosition = $this->_getSplitPosition($call);

        if ($splitPosition !== false) {
            $name = substr($call, 0, $splitPosition);
            $params = substr($call, $splitPosition + 1);
        } else {
            $name = $call;
            $params = '';
        }

        $snip['name'] = trim($name);
        if (Str::contains($params, $spacer)) {
            $params = str_replace("]{$spacer}]>", ']]>', $params);
        }
        $snip['params'] = ltrim($params, "?& \t\n");

        return $snip;
    }

    /**
     * @param $snip_name
     * @return mixed
     */
    public function getSnippetObject($snip_name)
    {
        $this->loadManagerThemeForElement($snip_name);

        if (array_key_exists($snip_name, $this->snippetCache)) {
            $snippetObject['name'] = $snip_name;
            $snippetObject['content'] = $this->snippetCache[$snip_name];
            if (isset($this->snippetCache[$snip_name . 'Props'])) {
                if (!isset($this->snippetCache[$snip_name . 'Props'])) {
                    $this->snippetCache[$snip_name . 'Props'] = '';
                }
                $snippetObject['properties'] = $this->snippetCache["{$snip_name}Props"];
            }
        } elseif (strpos($snip_name, '@') === 0 && isset($this->pluginEvent[substr($snip_name, 1)])) {
            $snippetObject['name'] = substr($snip_name, 1);
            $snippetObject['content'] = '$rs=$this->invokeEvent("' . $snippetObject['name'] . '",$params);echo trim(implode("",$rs));';

            $snippetObject['properties'] = '';
        } else {
            $snippetObject = $this->getSnippetFromDatabase($snip_name);

            $this->snippetCache[$snip_name] = $snippetObject['content'];
            $this->snippetCache["{$snip_name}Props"] = $snippetObject['properties'];
        }

        return $snippetObject;
    }

    public function getSnippetFromDatabase($snip_name): array
    {
        $snippetObject = [];

        /** @var \Illuminate\Database\Eloquent\Collection $snippetModelCollection */
        $snippetModelCollection = Models\SiteSnippet::where('name', '=', $snip_name)
            ->where('disabled', '=', 0)
            ->get();
        if ($snippetModelCollection->count() > 1) {
            evo_exit('Error $modx->getSnippetObject()' . $snip_name);
        }

        if ($snippetModelCollection->count() === 1) {
            /** @var Models\SiteSnippet $snippetModel */
            $snippetModel = $snippetModelCollection->first();
            $snip_content = $snippetModel->snippet;
            $snip_prop = $snippetModel->properties;

            $snip_prop = array_merge(
                $this->parseProperties($snip_prop),
                $this->parseProperties(optional($snippetModel->activeModule)->properties ?? [])
            );
            $snip_prop = empty($snip_prop) ? '{}' : json_encode($snip_prop);

        } else {
            $snip_content = null;
            $snip_prop = '';
        }
        $snippetObject['name'] = $snip_name;
        $snippetObject['content'] = $snip_content;
        $snippetObject['properties'] = $snip_prop;

        return $snippetObject;
    }

    /**
     * @deprecated use UrlProcessor::toAlias()
     */
    public function toAlias($text)
    {
        return UrlProcessor::toAlias($text);
    }

    /**
     * @deprecated use UrlProcessor::makeFriendlyURL()
     */
    public function makeFriendlyURL($pre, $suff, $alias, $isfolder = 0, $id = 0)
    {
        return UrlProcessor::makeFriendlyURL($pre, $suff, $alias, (bool) $isfolder, (int) $id);
    }

    /**
     * @deprecated use UrlProcessor::rewriteUrls()
     */
    public function rewriteUrls($documentSource)
    {
        return UrlProcessor::rewriteUrls($documentSource);
    }

    public function sendStrictURI()
    {
        $url = UrlProcessor::strictURI((string) $this->q, (int) $this->documentIdentifier);
        if ($url !== null) {
            $this->sendRedirect($url, 0, 'REDIRECT_HEADER', 'HTTP/1.0 301 Moved Permanently');
        }
    }

    /**
     * Load a document with its template variables and apply the current access rules.
     *
     * Before/after-load events may replace the result. A public frontend document
     * requested by ID is read without a group join; private documents and other
     * lookups still use the protected-document scope. The special
     * 'prepareResponse' flag also exposes the loaded array as documentObject.
     *
     * @param string $method Document lookup field, usually 'id' or 'alias'.
     * @param int|string $identifier Document ID or alias to resolve.
     * @param bool|string|null $isPrepareResponse Pass 'prepareResponse' when preparing the current response.
     * @return array<string, mixed> Document fields and template variables.
     */
    public function getDocumentObject($method, $identifier, $isPrepareResponse = false)
    {
        $cacheKey = md5(print_r(func_get_args(), true));
        if (isset($this->tmpCache[__FUNCTION__][$cacheKey])) {
            return $this->tmpCache[__FUNCTION__][$cacheKey];
        }

        // allow alias to be full path
        if ($method === 'alias') {
            $identifier = UrlProcessor::getFacadeRoot()->cleanDocumentIdentifier($identifier);
            $method = $this->documentMethod;
        }
        if ($method === 'alias' && $this->getConfig('use_alias_path') && array_key_exists($identifier, UrlProcessor::getFacadeRoot()->documentListing)) {
            $method = 'id';
            $identifier = UrlProcessor::getFacadeRoot()->documentListing[$identifier];
        }

        $out = $this->invokeEvent('OnBeforeLoadDocumentObject', compact('method', 'identifier'));

        if (is_array($out) && is_array($out[0])) {
            $documentObject = $out[0];
        } else {
            // get document
            $documentObject = null;
            if ($this->isFrontend() && $method === 'id') {
                // Public documents need no group lookup. Keep the ACL query below for private documents.
                $documentObject = SiteContent::toArrays(SiteContent::query()
                    ->where('site_content.id', $identifier)
                    ->where('site_content.privateweb', 0)
                    ->limit(1))[0] ?? null;
            }
            if (is_null($documentObject)) {
                $documentObject = SiteContent::toArrays(SiteContent::query()
                    ->withoutProtected()
                    ->where('site_content.' . $method, $identifier)
                    ->limit(1))[0] ?? null;
            }
            if (is_null($documentObject)) {
                $seclimit = 0;
                if ($this->getConfig('unauthorized_page')) {
                    // method may still be alias, while identifier is not full path alias, e.g. id not found above
                    if ($method === 'alias') {
                        $seclimit = DocumentGroup::query()
                            ->join('site_content')
                            ->where('document_groups.document', 'sc.id')
                            ->where('site_content.alias', \DB::Raw($identifier))
                            ->exists();
                    } else {
                        $seclimit = DocumentGroup::query()
                            ->where('document', \DB::Raw($identifier))
                            ->exists();
                    }
                    if ($seclimit) {
                        // match found but not publicly accessible, send the visitor to the unauthorized_page
                        $this->sendUnauthorizedPage();
                    } else {
                        $this->sendErrorPage();
                    }
                }
                // No such document (this used to end in a fatal error on null->toArray()).
                $this->sendErrorPage();
            }
            //this is now the document :)
            unset($documentObject['document_group'], $documentObject['document']);
            $documentObject['id'] = $identifier;

            if ($isPrepareResponse === 'prepareResponse') {
                $this->documentObject = &$documentObject;
            }

            $out = $this->invokeEvent('OnLoadDocumentObject', compact('method', 'identifier', 'documentObject'));

            if (is_array($out) && is_array($out[0])) {
                $documentObject = $out[0];
            }

            if ($documentObject['template']) {
                // load TVs and merge with document - Orig by Apodigm - Docvars
                $tvs = SiteTmplvar::documentValuesQuery((int) $documentObject['id'], (int) $documentObject['template'])->get();

                $tmplvars = [];
                foreach ($tvs as $tv) {
                    $name = $tv->name;
                    $value = $tv->value;
                    if ($value == '') $value = $tv->default_text;
                    $tmplvars[$name] = [
                        $name,
                        $value,
                        $tv->display,
                        $tv->display_params,
                        $tv->type
                    ];
                }
                $documentObject = array_merge($documentObject, $tmplvars);

                $templateId = (int) $documentObject['template'];
                $documentObject['templatealias'] = TemplateProcessor::getTemplateAlias($templateId);
            }
            $out = $this->invokeEvent(
                'OnAfterLoadDocumentObject'
                , compact('method', 'identifier', 'documentObject')
            );

            if (is_array($out) && array_key_exists(0, $out) !== false && is_array($out[0])) {
                $documentObject = $out[0];
            }
        }
        $this->tmpCache[__FUNCTION__][$cacheKey] = $documentObject;

        return $documentObject;
    }

    public function makeDocumentObject($id, $values = true)
    {
        if (\is_array($this->documentObject) && $id === $this->documentObject['id']) {
            $documentObject = $this->documentObject;
            if ($values === true) {
                foreach ($documentObject as $key => $value) {
                    if (\is_array($value)) {
                        $documentObject[$key] = $value[1] ?? '';
                    }
                }
            }
            return $documentObject;
        }

        $documentObject = \EvolutionCMS\Models\SiteContent::findOrFail((int) $id)->toArray();
        if ($documentObject === null) {
            return [];
        }

        $rs = \DB::table('site_tmplvars as tv')
            ->select('tv.*', 'tvc.value', 'tv.default_text')
            ->join('site_tmplvar_templates as tvtpl', 'tvtpl.tmplvarid', '=', 'tv.id')
            ->leftJoin('site_tmplvar_contentvalues as tvc', function ($join) use ($documentObject) {
                $join->on('tvc.tmplvarid', '=', 'tv.id');
                $join->on('tvc.contentid', '=', \DB::raw((int) $documentObject['id']));
            })->where('tvtpl.templateid', (int) $documentObject['template'])->get();

        $tmplvars = [];
        foreach ($rs as $row) {

            if ($row->value == '') {
                $row->value = $row->default_text;
            }
            $tmplvars[$row->name] = [
                $row->name,
                $row->value,
                $row->display,
                $row->display_params,
                $row->type
            ];
        }
        $documentObject = array_merge($documentObject, $tmplvars);
        if ($values === true) {
            foreach ($documentObject as $key => $value) {
                if (\is_array($value)) {
                    $documentObject[$key] = $value[1] ?? '';
                }
            }
        }
        return $documentObject;
    }

    /**
     * Parse a source string.
     *
     * Handles most Evolution CMS tags. Exceptions include:
     *   - uncached snippet tags [!...!]
     *   - URL tags [~...~]
     *
     * @param string $source
     * @return string
     */
    public function parseDocumentSource($source)
    {
        // set the number of times we are to parse the document source
        $this->minParserPasses = !$this->minParserPasses ? 2 : $this->minParserPasses;
        $this->maxParserPasses = !$this->maxParserPasses ? 10 : $this->maxParserPasses;

        $passes = $this->minParserPasses;
        for ($i = 0; $i < $passes; $i++) {
            // get source length if this is the final pass
            if ($i == ($passes - 1)) {
                $st = md5($source);
            }
            if ($this->dumpSnippets == 1) {
                $this->snippetsCode .= "<fieldset><legend><b style='color: #821517;'>PARSE PASS '.($i + 1).'</b></legend><p>The following snippets (if any) were parsed during this pass.</p>";
            }

            // invoke OnParseDocument event
            $this->documentOutput = $source; // store source code so plugins can
            $this->invokeEvent('OnParseDocument'); // work on it via $modx->documentOutput
            $source = $this->documentOutput;

            if ($this->getConfig('enable_at_syntax')) {
                $source = $this->ignoreCommentedTagsContent($source);
                $source = $this->mergeConditionalTagsContent($source);
            }

            $source = $this->mergeSettingsContent($source);
            $source = $this->mergeDocumentContent($source);
            $source = $this->mergeChunkContent($source);
            $source = $this->evalSnippets($source);
            $source = $this->mergePlaceholderContent($source);

            if ($this->dumpSnippets == 1) {
                $this->snippetsCode .= '</fieldset><br />';
            }
            if ($i == ($passes - 1) && $i < ($this->maxParserPasses - 1)) {
                // check if source content was changed
                if ($st != md5($source)) {
                    $passes++;
                } // if content change then increase passes because
            } // we have not yet reached maxParserPasses
        }

        return $source;
    }

    public function setRouterMiddleware()
    {
        $middleware = \EvoSessionProxy::filterMiddleware(array_merge(
            config('app.middleware.global', []),
            config('middleware.global', [])
        ));

        $priority = config('middleware.priority');

        if (is_array($priority) && count($priority)) {
            $this->router->middlewarePriority = $priority;
        }

        $this->router->middlewareGroup('web', $middleware);

        $aliases = array_merge(
            config('app.middleware.aliases', []),
            config('middleware.aliases', [])
        );

        foreach ($aliases as $key => $class) {
            $this->router->aliasMiddleware($key, $class);
        }
    }

    public function processRoutes()
    {
        $request = Request::createFromGlobals();
        if (isset($_GET['evo_two_factor'])) {
            // the path of its route (RoutingServiceProvider), whatever address the parameter came with
            $request->server->set('REQUEST_URI', '/evo_two_factor');
            $request->server->set('SCRIPT_NAME', '/index.php');
        }
        $this->instance(Request::class, $request);
        $this->alias(Request::class, 'request');

        $this->setRouterMiddleware();

        $bufferLevel = ob_get_level();
        $this->parserStarted = false;

        try {
            try {
                $response = $this->router->dispatch($request);
            } catch (NotFoundHttpException | MethodNotAllowedException $exception) {
                if ($this->parserStarted) {
                    throw $exception;
                }
                $this->discardBuffers($bufferLevel);
                $this->executeParser();
                evo_exit();
            }
        } catch (HttpResponseException $exception) {
            $this->discardBuffers($bufferLevel);
            $response = $exception->getResponse();
        } catch (HttpExceptionInterface $exception) {
            $this->discardBuffers($bufferLevel);
            if ($exception->getStatusCode() === 404) {
                // a document that aborts: a route that does has been given to the parser above
                $this->sendErrorPage();
            }
            $response = HttpExceptionResponse::make($exception);
        }

        $response->send();
    }

    /**
     * Drop what was printed before a request was aborted, snippets and views included.
     *
     * Stop at a non-removable buffer so HTTP error handling can finish. Clean the
     * remaining buffer only when allowed; output below a locked buffer cannot be reached.
     *
     * @param int $level Output-buffer depth before dispatching the request.
     * @return void
     */
    private function discardBuffers(int $level): void
    {
        while (ob_get_level() > $level) {
            if (!(ob_get_status()['flags'] & PHP_OUTPUT_HANDLER_REMOVABLE) || !@ob_end_clean()) {
                break;
            }
        }
        $buffer = ob_get_status();
        if (($buffer['flags'] ?? 0) & PHP_OUTPUT_HANDLER_CLEANABLE) {
            ob_clean();
        }
    }

    /**
     * Starts the parsing operations.
     *
     * - connects to the db
     * - gets the settings (including system_settings)
     * - gets the document/resource identifier as in the query string
     * - finally calls prepareResponse()
     */
    public function executeParser()
    {
        if (is_cli()) {
            throw new \RuntimeException('Call DocumentParser::executeParser on CLI mode');
        }

        $this->parserStarted = true;

        $this->_IIS_furl_fix(); // IIS friendly url fix

        // check site settings
        if ($this->checkSiteStatus()) {
            // make sure the cache doesn't need updating
            $this->updatePubStatus();

            // find out which document we need to display
            $this->documentMethod = filter_input(INPUT_GET, 'q') ? 'alias' : 'id';
            $this->documentIdentifier = $this->getDocumentIdentifier($this->documentMethod);
        } else {
            header('HTTP/1.0 503 Service Unavailable');
            $this->setSystemCacheKey('unavailable');
            if (!$this->config['site_unavailable_page']) {
                // display offline message
                $this->documentContent = $this->getConfig('site_unavailable_message');
                $this->outputContent();
                evo_exit(); // stop processing here, as the site's offline
            }

            // setup offline page document settings
            $this->documentMethod = 'id';
            $this->documentIdentifier = $this->getConfig('site_unavailable_page');
        }

        if ($this->documentMethod !== 'alias') {
            $DLTemplate = \DLTemplate::getInstance(evo());
            $DLTemplate->setTemplatePath('views/');
            // invoke OnWebPageInit event
            $this->invokeEvent("OnWebPageInit");
            // invoke OnLogPageView event
            if ($this->getConfig('track_visitors') == 1) {
                $this->invokeEvent("OnLogPageHit");
            }
            if ($this->getConfig('seostrict') == '1') {
                $this->sendStrictURI();
            }
            $this->prepareResponse();
            return;
        }

        $this->documentIdentifier = UrlProcessor::cleanDocumentIdentifier($this->documentIdentifier, $this->documentMethod);

        // Check use_alias_path and check if $this->virtualDir is set to anything, then parse the path
        if ($this->getConfig('use_alias_path') == 1) {
            $virtualDir = UrlProcessor::getFacadeRoot()->virtualDir;
            $alias = ($virtualDir != '' ? $virtualDir . '/' : '') . $this->documentIdentifier;
            if (isset(UrlProcessor::getFacadeRoot()->documentListing[$alias])) {
                $this->documentIdentifier = UrlProcessor::getFacadeRoot()->documentListing[$alias];
            } else {
                if ($this->getConfig('aliaslistingfolder') == 1 || $this->getConfig('full_aliaslisting') == 1) {
                    $docId = null;
                    // A folder path not in the listing took a query per segment; a path
                    // of plain aliases is resolved with one, anything else as before.
                    if ($virtualDir != '' && !isset(UrlProcessor::getFacadeRoot()->documentListing[$virtualDir])) {
                        $docId = UrlProcessor::getFacadeRoot()->findIdByAliasPath($alias);
                    }
                    if ($docId === null) {
                        $parent = $virtualDir ? UrlProcessor::getIdFromAlias($virtualDir) : 0;
                        $docId = SiteContent::query()
                            ->where('deleted', 0)
                            ->where('parent', $parent)
                            ->where('alias', $this->documentIdentifier)
                            ->toBase()->value('id');
                    }
                    if (is_null($docId)) {
                        $this->sendErrorPage();
                    }
                    $this->documentIdentifier = (int) $docId;
                } else {
                    $this->sendErrorPage();
                }
            }
        } else {
            if (isset(UrlProcessor::getFacadeRoot()
                    ->documentListing[$this->documentIdentifier])) {
                $this->documentIdentifier = UrlProcessor::getFacadeRoot()
                    ->documentListing[$this->documentIdentifier];
            } else {
                $docId = SiteContent::query()
                    ->where('deleted', 0)
                    ->where('alias', $this->documentIdentifier)
                    ->toBase()->value('id');
                if (is_null($docId)) {
                    $this->sendErrorPage();
                }
                $this->documentIdentifier = (int) $docId;
            }
        }
        $this->documentMethod = 'id';
        $DLTemplate = \DLTemplate::getInstance(evo());
        $DLTemplate->setTemplatePath('views/');

        // invoke OnWebPageInit event
        $this->invokeEvent('OnWebPageInit');
        // invoke OnLogPageView event
        if ($this->getConfig('track_visitors') == 1) {
            $this->invokeEvent('OnLogPageHit');
        }
        if ($this->getConfig('seostrict') == '1') {
            $this->sendStrictURI();
        }
        $this->prepareResponse();
    }

    /**
     * @param $path
     * @param null $suffix
     * @return mixed
     */
    public function mb_basename($path, $suffix = null)
    {
        $exp = explode('/', $path);

        return str_replace($suffix, '', end($exp));
    }

    public function _IIS_furl_fix()
    {
        if ($this->getConfig('friendly_urls') != 1) {
            return;
        }

        if (!Str::contains($_SERVER['SERVER_SOFTWARE'], 'Microsoft-IIS')) {
            return;
        }

        $url = $_SERVER['QUERY_STRING'];
        $err = substr($url, 0, 3);
        if ($err !== '404' && $err !== '405') {
            return;
        }

        $k = array_keys($_GET);
        unset($_GET[$k[0]], $_REQUEST[$k[0]]);
        // remove 404,405 entry
        $qp = parse_url(str_replace(EVO_SITE_URL, '', substr($url, 4)));
        $qp = is_array($qp) ? $qp : [];
        $query = (string) ($qp['query'] ?? '');
        $path = (string) ($qp['path'] ?? '');
        $_SERVER['QUERY_STRING'] = $query;
        if ($query !== '') {
            parse_str($query, $qv);
            // protect.inc.php has already run, so the rebuilt values need the same treatment
            modx_sanitize_gpc($qv);
            foreach ($qv as $n => $v) {
                $_REQUEST[$n] = $_GET[$n] = $v;
            }
        }
        $path = getSanitizedValue($path);
        $_SERVER['PHP_SELF'] = EVO_BASE_URL . $path;
        $this->q = $path;
    }

    /**
     * The next step called at the end of executeParser()
     *
     * - checks cache
     * - checks if document/resource is deleted/unpublished
     * - checks if resource is a weblink and redirects if so
     * - gets template and parses it
     * - ensures that postProcess is called when PHP is finished
     */
    public function prepareResponse()
    {
        // we now know the method and identifier, let's check the cache

        if ($this->getConfig('enable_cache') == 2 && $this->isLoggedIn('mgr')) {
            $this->setConfig('enable_cache', 0);
        }

        if ($this->getConfig('enable_cache')) {
            $this->documentContent = $this->getDocumentObjectFromCache($this->documentIdentifier, true);
        } else {
            $this->documentContent = '';
        }

        // If cached page scheduled un-publish time has since passed, drop only this page cache
        if ($this->documentContent !== '' && $this->isScheduledUnpublished($this->documentObject)) {
            $this->clearCache((string) $this->documentIdentifier);
            $this->documentContent = '';
        }

        $template = false;
        $this->runDocumentParser = true;
        if ($this->documentContent == '') {

            // get document object from DB
            $this->documentObject = $this->getDocumentObject(
                $this->documentMethod
                , $this->documentIdentifier
                , 'prepareResponse'
            );

            // write the documentName to the object
            $this->documentName = &$this->documentObject['pagetitle'];

            // check if we should not hit this document
            if ($this->documentObject['hide_from_tree'] == 1) {
                $this->setConfig('track_visitors', 0);
            }

            if ($this->documentObject['deleted'] == 1) {
                $this->sendErrorPage();
            } // validation routines
            elseif (
                ($this->documentObject['published'] == 0 && !$this->isScheduledPublished($this->documentObject))
                || $this->isScheduledUnpublished($this->documentObject)
            ) {
                $this->_sendErrorForUnpubPage();
            } elseif ($this->documentObject['type'] === 'reference') {
                $this->_sendRedirectForRefPage($this->documentObject['content']);
            }

            $template = TemplateProcessor::getBladeDocumentContent();
            $this->documentTemplateView = $template ? (string) $template : '';

            // A file is finished output; the database holds source. A plugin may flip this on OnLoadWebDocument, below.
            $this->runDocumentParser = !$template;

            if ($template) {
                $this->documentObject['cacheable'] = 0;
                /** @var \Illuminate\View\View $tpl */

                if (isset($this->documentObject['id'])) {
                    $data = [
                        'modx' => $this,
                        'documentObject' => $this->makeDocumentObject($this->documentObject['id'])
                    ];
                } else {
                    $data = [
                        'modx' => $this,
                        'documentObject' => [],
                        'siteContentObject' => []
                    ];
                }

                $viewData = $this->getDataForView();

                $this['view']->share(array_merge($data, $viewData));

                if ($this->isChunkProcessor('DLTemplate')) {
                    app('DLTemplate')->blade->share(array_merge($data, $viewData));
                }

                // A template that pinned an engine names the exact file, so the
                // view factory is handed a path rather than a name - resolving
                // a name would put the question back to extension registration
                // order and hand the document to whichever engine booted last.
                $viewPath = TemplateProcessor::getDocumentViewPath();

                $tpl = $viewPath !== ''
                    ? $this['view']->file($viewPath, $viewData)
                    : $this['view']->make($template, $viewData);
                $templateCode = $tpl->render();
            } else {
                // get the template and start parsing!
                if (!$this->documentObject['template']) {
                    $templateCode = '[*content*]';
                } // use blank template
                else {
                    $templateCode = TemplateProcessor::getTemplateCodeFromDB($this->documentObject['template']);
                }

                if (strpos($templateCode, '@INCLUDE') === 0) {
                    $templateCode = $this->atBindInclude($templateCode);
                }
            }

            $this->documentContent = &$templateCode;

            // invoke OnLoadWebDocument event
            $this->invokeEvent('OnLoadWebDocument');

            if ($this->runDocumentParser) {
                // Parse document source
                $this->documentContent = $this->parseDocumentSource($this->documentContent);
            }

            $this->documentGenerated = 1;
        } else {
            $this->documentGenerated = 0;
        }

        if ($this->getConfig('error_page') == $this->documentIdentifier) {
            if ($this->getConfig('error_page') != $this->getConfig('site_start')) {
                header('HTTP/1.0 404 Not Found');
            }
        }

        // A template file is not cached (cacheable = 0 above), but OnWebPageComplete fires for it too.
        evo_register_shutdown([
            &$this,
            'postProcess'
        ]); // tell PHP to call postProcess when it shuts down

        // [!snippets!], [^stats^], tag cleanup, URL rewriting, escaped tag recovery.
        $this->outputContent(false, $this->runDocumentParser);
    }

    public function _sendErrorForUnpubPage()
    {
        // Can't view unpublished pages !$this->checkPreview()
        if (!$this->hasPermission('view_unpublished', 'mgr') && !$this->hasPermission('view_unpublished')) {
            $this->sendErrorPage();
            return;
        }

        $udperms = new Legacy\Permissions();
        $udperms->user = $this->getLoginUserID();
        $udperms->document = $this->documentIdentifier;
        $udperms->role = $_SESSION['mgrRole'];
        // Doesn't have access to this document
        if (!$udperms->checkPermissions()) {
            $this->sendErrorPage();
        }
    }

    /**
     * Resolve a stored reference resource and redirect to its validated target.
     *
     * Resource links may leave the site; ordinary sendRedirect() calls remain local.
     *
     * @param string $url Stored resource content: document ID, internal tag or URL
     */
    public function _sendRedirectForRefPage($url)
    {
        // check whether it's a reference
        if (preg_match('@^[1-9]\d*$@', $url)) {
            $url = UrlProcessor::makeUrl($url); // if it's a bare document id
        } elseif (Str::contains($url, '[~')) {
            $url = UrlProcessor::rewriteUrls($url); // if it's an internal docid tag, process it
        }
        $url = $this->resolveWeblinkPath($url);
        // The resource's stored link is trusted configuration, not a request return URL.
        $this->sendRedirect($url, 0, '', 302, true);
        evo_exit();
    }

    /**
     * Anchors a site-relative weblink path ("assets/files/doc.pdf", as the file browser inserts it)
     * to the site base URL. Front-end pages resolve such paths through <base href>, but a Location
     * header is resolved against the weblink's own URL, so "/folder/link/" would become
     * "/folder/link/assets/files/doc.pdf".
     */
    public function resolveWeblinkPath(string $url, ?string $baseUrl = null): string
    {
        if ($url === '' || str_contains('/?#\\', $url[0]) || preg_match('@^[a-z][a-z0-9+.-]*:@i', $url)) {
            return $url;
        }

        return rtrim($baseUrl ?? EVO_BASE_URL, '/') . '/' . $url;
    }

    /**
     * @deprecated use TemplateProcessor::getTemplateCodeFromDB()
     */
    public function _getTemplateCodeFromDB($templateID)
    {
        return TemplateProcessor::getTemplateCodeFromDB($templateID);
    }

    /**
     * Returns an array of all parent record IDs for the id passed.
     *
     * @param int $id Docid to get parents for.
     * @param int $height The maximum number of levels to go up, default 10.
     * @return array
     */
    public function getParentIds($id, $height = 10)
    {
        $parents = [];
        while ($id && $height--) {
            $aliasListing = get_by_key(
                UrlProcessor::getFacadeRoot()->aliasListing
                , $id
                , []
                , 'is_array'
            );
            $tmp = get_by_key($aliasListing, 'parent');
            $cerrent_id = $id;
            if ($this->getConfig('aliaslistingfolder')) {
                $id = $tmp ?? (int) Models\SiteContent::findOrNew($id)->parent;
            } else {
                $id = $tmp;
            }

            if ((int) $id === 0) {
                break;
            }
            $parents[$cerrent_id] = (int) $id;
        }

        return $parents;
    }

    /**
     * @param $id
     * @param int $top
     * @return mixed
     */
    public function getUltimateParentId($id, $top = 0)
    {
        $i = 0;
        while ($id && $i < 20) {
            if ($top == UrlProcessor::getFacadeRoot()->aliasListing[$id]['parent']) {
                break;
            }
            $id = UrlProcessor::getFacadeRoot()->aliasListing[$id]['parent'];
            $i++;
        }

        return $id;
    }

    /**
     * Returns an array of child IDs belonging to the specified parent.
     *
     * @param int $id The parent resource/document to start from
     * @param int $depth How many levels deep to search for children, default: 10
     * @param array $children Optional array of docids to merge with the result.
     * @return array Contains the document Listing (tree) like the sitemap
     * @throws InvalidFieldException
     * @throws TableNotDefinedException
     */
    public function getChildIds($id, $depth = 10, $children = [])
    {
        $cached = &$this->childIdsCache;

        $cacheKey = md5(print_r(func_get_args(), true));
        if (isset($cached[$cacheKey])) {
            return $cached[$cacheKey];
        }
        $cached[$cacheKey] = [];

        if ($this->getConfig('aliaslistingfolder') == 1) {
            $id = is_array($id) ? $id : [$id];
            $res = \EvolutionCMS\Models\SiteContent::withTrashed()->select(['id', 'alias', 'isfolder', 'parent'])
                ->whereIn('parent', $id)
                ->get()->toArray();

            $idx = [];
            foreach ($res as $row) {
                $pAlias = '';
                if (isset(UrlProcessor::getFacadeRoot()->aliasListing[$row['parent']])) {
                    if (UrlProcessor::getFacadeRoot()->aliasListing[$row['parent']]['path']) {
                        $pAlias .= UrlProcessor::getFacadeRoot()->aliasListing[$row['parent']]['path'] . '/';
                    }
                    if (UrlProcessor::getFacadeRoot()->aliasListing[$row['parent']]['alias']) {
                        $pAlias .= UrlProcessor::getFacadeRoot()->aliasListing[$row['parent']]['alias'] . '/';
                    }
                }
                $children[$pAlias . $row['alias']] = $row['id'];
                if ($row['isfolder']) {
                    $idx[] = $row['id'];
                }
            }
            $depth--;
            if ($idx && $depth) {
                $children = $this->getChildIds($idx, $depth, $children);
            }
            $cached[$cacheKey] = $children;

            return $children;
        }

        // Initialise a static array to index parents->children
        $documentMap_cache = &$this->childMapCache;
        if (!$documentMap_cache) {
            foreach ($this->documentMap as $document) {
                foreach ($document as $p => $c) {
                    $documentMap_cache[$p][] = $c;
                }
            }
        }

        // Get all the children for this parent node
        if (isset($documentMap_cache[$id])) {
            $depth--;
            foreach ($documentMap_cache[$id] as $childId) {
                if (strlen(UrlProcessor::getFacadeRoot()->aliasListing[$childId]['path'])) {
                    $pkey = "{UrlProcessor::getFacadeRoot()->aliasListing[" . $childId . "]['path']}/" . UrlProcessor::getFacadeRoot()->aliasListing[$childId]['alias'];
                } else {
                    $pkey = UrlProcessor::getFacadeRoot()->aliasListing[$childId]['alias'];
                }
                if ($pkey == '') {
                    $pkey = (string) $childId;
                }
                $children[$pkey] = $childId;

                if ($depth && isset($documentMap_cache[$childId])) {
                    $children += $this->getChildIds($childId, $depth);
                }
            }
        }

        $cached[$cacheKey] = $children;

        return $children;
    }

    /**
     * Displays a javascript alert message in the web browser and quit
     *
     * @param string $msg Message to show, as plain text
     * @param string $url URL to redirect to
     */
    public function webAlertAndQuit($msg, $url = '')
    {
        $manager_charset = Arr::get($GLOBALS, 'modx_manager_charset', $this->getConfig('modx_charset'));
        $lang_attribute = Arr::get($GLOBALS, 'modx_lang_attribute', $this->getConfig('lang_code'));

        if (Arr::get($GLOBALS, 'modx_textdir', $this->getConfig('manager_direction')) === 'rtl') {
            $textdir = 'rtl';
        } else {
            $textdir = 'ltr';
        }

        if (stripos($url, 'javascript:') === 0) {
            $fnc = substr($url, 11);
        } elseif ($url === '#') {
            $fnc = '';
        } elseif (!$url) {
            $fnc = 'history.back(-1);';
        } else {
            $fnc = "window.location.href='" . addslashes($url) . "';";
        }

        $style = '';
        if (IN_MANAGER_MODE) {
            $path = 'media/style/' . \EvolutionCMS\ManagerTheme::resolveAssetTheme((string)$this->getConfig('manager_theme')) . '/';
            if (\EvolutionCMS\Support\Formatter\CSSMinify::isCacheCurrent(EVO_MANAGER_PATH . $path . 'css/styles.min.css')) {
                $file_name = 'css/styles.min.css';
            } else {
                $file_name = 'style.css';
            }
            $style = '<link rel="stylesheet" type="text/css" href="' . EVO_MANAGER_URL . $path . $file_name . '?v=' . Arr::get($GLOBALS, 'lastInstallTime', time()) . '"/>';
        }

        ob_get_clean();
        echo '<!DOCTYPE html>
            <html lang="' . $lang_attribute . '" dir="' . $textdir . '">
                <head>
                <title>Evolution CMS :: Alert</title>
                <meta http-equiv="Content-Type" content="text/html; charset=' . $manager_charset . ';">
                ' . $style . "
                <script>
                    function __alertQuit() {
                        var el = document.querySelector('p');
                        alert(el.textContent || el.innerText || '');
                        el.remove();
                        " . $fnc . "
                    }
                    // after load: a manager tab or popup frame replaces alert() in its own onload; a timer
                    // started earlier fires first on a slow stylesheet, and the message shows twice
                    window.addEventListener('load', function () { window.setTimeout(__alertQuit, 100); });
                </script>
            </head>
            <body>
                <p>" . htmlspecialchars((string)$msg, ENT_QUOTES, $manager_charset) . '</p>
            </body>
        </html>';
        evo_exit();
    }

    /**
     * Returns 1 if user has the currect permission
     *
     * @param string $pm Permission name
     * @return int Why not bool?
     */
    public function hasPermission($pm, $context = '')
    {
        if (empty($context)) {
            $context = $this->getContext();
        }
        $state = 0;
        $pms = get_by_key($_SESSION, $context . 'Permissions', [], 'is_array');
        if ($pms) {
            $state = (isset($pms[$pm]) && (bool) $pms[$pm] === true);
        }

        return (int) $state;
    }

    /**
     * @param array $permissions
     * @return bool
     */
    public function hasAnyPermissions(array $permissions, $context = '')
    {
        if (empty($context)) {
            $context = $this->getContext();
        }
        foreach ($permissions as $p) {
            if ($this->hasPermission($p, $context)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Returns true if element is locked
     *
     * @param int $type Types: 1=template, 2=tv, 3=chunk, 4=snippet, 5=plugin, 6=module, 7=resource, 8=role
     * @param int $id Element- / Resource-id
     * @param bool $includeThisUser true = Return also info about actual user
     * @return array lock-details or null
     */
    public function elementIsLocked($type, $id, $includeThisUser = false)
    {
        $id = (int) $id;
        $type = (int) $type;
        if (!$type || !$id) {
            return null;
        }

        // Build lockedElements-Cache at first call
        $this->buildLockedElementsCache();
        if (!$includeThisUser && get_by_key($this->lockedElements, $type . '.' . $id . '.sid') == $this->sid) {
            return null;
        }

        if (isset($this->lockedElements[$type][$id])) {
            return $this->lockedElements[$type][$id];
        }

        return null;
    }

    /**
     * Returns Locked Elements as Array
     *
     * @param int $type Types: 0=all, 1=template, 2=tv, 3=chunk, 4=snippet, 5=plugin, 6=module, 7=resource, 8=role
     * @param bool $minimumDetails true =
     * @return array|mixed|null
     */
    public function getLockedElements($type = 0, $minimumDetails = false)
    {
        $this->buildLockedElementsCache();

        if (!$minimumDetails) {
            $lockedElements = $this->lockedElements;
        } else {
            // Minimum details for HTML / Ajax-requests
            $lockedElements = [];
            foreach ($this->lockedElements as $elType => $elements) {
                foreach ($elements as $elId => $el) {
                    $lockedElements[$elType][$elId] = [
                        'username' => $el['username'],
                        'lasthit_df' => $el['lasthit_df'],
                        'state' => $this->determineLockState($el['internalKey'])
                    ];
                }
            }
        }

        if ($type == 0) {
            return $lockedElements;
        }

        $type = (int) $type;
        if (isset($lockedElements[$type])) {
            return $lockedElements[$type];
        }

        return [];
    }

    /**
     * Builds the Locked Elements Cache once
     */
    public function buildLockedElementsCache()
    {
        if ($this->lockedElements === null) {
            $this->lockedElements = [];
            $this->cleanupExpiredLocks();
            $rs = ActiveUserLock::query()
                ->select('sid', 'internalKey', 'elementType', 'elementId', 'lasthit', 'username')
                ->leftJoin('users', 'active_user_locks.internalKey', '=', 'users.id')
                ->get();
            foreach ($rs->toArray() as $row) {
                $this->lockedElements[$row['elementType']][$row['elementId']] = [
                    'sid' => $row['sid'],
                    'internalKey' => $row['internalKey'],
                    'username' => $row['username'],
                    'elementType' => $row['elementType'],
                    'elementId' => $row['elementId'],
                    'lasthit' => $row['lasthit'],
                    'lasthit_df' => $this->toDateFormat($row['lasthit']),
                    'state' => $this->determineLockState($row['sid'])
                ];
            }
        }
    }

    /**
     * Cleans up the active user locks table
     */
    public function cleanupExpiredLocks()
    {
        // Clean-up active_user_sessions first
        $validSessionTimeLimit = ActiveUserSession::validSince((int) $this->time, (int) $this->getConfig('session_timeout'));
        ActiveUserSession::where('lasthit', '<', (int) $validSessionTimeLimit)->delete();

        // Clean-up active_user_locks
        $activeUsers = ActiveUserSession::select('sid', 'internalKey')->get();

        if ($activeUsers->count() > 0) {
            $rs = $activeUsers->toArray();
            $userSids = [];
            foreach ($rs as $row) {
                $userSids[] = $row['sid'];
            }
            ActiveUserLock::whereNotIn('sid', $userSids)->delete();
        } else {
            ActiveUserLock::query()->truncate();
        }
    }

    /**
     * Cleans up the active users table
     */
    public function cleanupMultipleActiveUsers()
    {
        $timeout = 20 * 60; // Delete multiple user-sessions after 20min
        $validSessionTimeLimit = $this->time - $timeout;

        $activeUserSids = ActiveUserSession::pluck('sid')->toArray();

        $activeUsers = ActiveUser::query()->orderBy('lasthit', 'DESC')->get();

        if ($activeUsers->count() > 0) {
            $rs = $activeUsers->toArray();
            $internalKeyCount = [];
            $deleteSids = [];
            foreach ($rs as $row) {
                if (!isset($internalKeyCount[$row['internalKey']])) {
                    $internalKeyCount[$row['internalKey']] = 0;
                }
                $internalKeyCount[$row['internalKey']]++;

                if ($internalKeyCount[$row['internalKey']] > 1
                    && !in_array($row['sid'], $activeUserSids)
                    && $row['lasthit'] < $validSessionTimeLimit) {
                    $deleteSids[] = $row['sid'];
                };
            }

            if (count($deleteSids) > 0) {
                ActiveUser::query()->whereIn('sid', $deleteSids)->delete();
            }
            return;
        }

    }

    /**
     * Determines state of a locked element acc. to user-permissions
     *
     * @param $sid
     * @return int $state States: 0=No display, 1=viewing this element, 2=locked, 3=show unlock-button
     * @internal param int $internalKey : ID of User who locked actual element
     */
    public function determineLockState($sid)
    {
        if (!$this->hasPermission('display_locks')) {
            return 0;
        }

        if ($sid == $this->sid) {
            return 1;
        }

        if ($this->hasPermission('remove_locks')) {
            return 3;
        }

        return 2;
    }

    /**
     * Locks an element
     *
     * @param int $type Types: 1=template, 2=tv, 3=chunk, 4=snippet, 5=plugin, 6=module, 7=resource, 8=role
     * @param int $id Element- / Resource-id
     * @return bool
     * @throws \AgelxNash\Modx\Evo\Database\Exceptions\Exception
     * @throws TableNotDefinedException
     */
    public function lockElement($type, $id)
    {
        $userId = $this->isBackend() && $_SESSION['mgrInternalKey'] ? $_SESSION['mgrInternalKey'] : 0;
        $type = (int) $type;
        $id = (int) $id;
        if (!$type || !$id || !$userId) {
            return false;
        }
        Services\ManagerActivity::instance()->lock($type, $id, (int) $userId, (string) $this->sid, (int) $this->time);

        return true;
    }

    /**
     * Unlocks an element
     *
     * @param int $type Types: 1=template, 2=tv, 3=chunk, 4=snippet, 5=plugin, 6=module, 7=resource, 8=role
     * @param int $id Element- / Resource-id
     * @param bool $includeAllUsers true = Deletes not only own user-locks
     * @return bool
     * @throws \AgelxNash\Modx\Evo\Database\Exceptions\Exception
     * @throws TableNotDefinedException
     */
    public function unlockElement($type, $id, $includeAllUsers = false)
    {
        $userId = $this->isBackend() && $_SESSION['mgrInternalKey'] ? $_SESSION['mgrInternalKey'] : 0;
        $type = (int) $type;
        $id = (int) $id;
        if (!$type || !$id) {
            return false;
        }

        if (!$includeAllUsers) {
            return ActiveUserLock::where('internalKey', $userId)
                ->where('elementType', $type)
                ->where('elementId', $id)
                ->delete();
        }

        return \EvolutionCMS\Models\ActiveUserLock::where(['elementType' => $type, 'elementId' => $id])->delete();
    }

    /**
     * Updates table "active_user_sessions" with userid, lasthit, IP
     */
    public function updateValidatedUserSession()
    {
        if (!$this->sid) {
            return;
        }

        // Get user IP; the forwarding headers are client-controlled, so only a well-formed address is kept
        $_SESSION['ip'] = Support\ClientIp::fromServer($_SERVER);

        // web users are stored with negative keys
        $userId = $this->getLoginUserType() == 'manager' ? $this->getLoginUserID() : -$this->getLoginUserID();
        if ($userId != false) {
            Services\ManagerActivity::instance()
                ->touchSession((int) $userId, (string) $this->sid, (int) $this->time, (string) $_SESSION['ip']);
        }
    }

    /**
     * Add an a alert message to the system event log
     *
     * @param int $evtid Event ID
     * @param int $type Types: 1 = information, 2 = warning, 3 = error, 4 = mail accepted for delivery
     * @param string $msg Message to be logged
     * @param string $source source of the event (module, snippet name, etc.)
     *                       Default: Parser
     */
    public function logEvent($evtid, $type, $msg, $source = 'Parser')
    {
        if (!$this->getDatabase()->getConnection()->getDatabaseName()) {
            return;
        }
        if (strpos($this['config']->get('database.connections.default.charset'), 'utf8') === 0 && extension_loaded('mbstring')) {
            $esc_source = mb_substr($source, 0, 50, 'UTF-8');
        } else {
            $esc_source = substr($source, 0, 50);
        }

        // Prefer a verified manager, then a verified web user; only unauthenticated work stays actorless.
        $LoginUserID = $this->getLoginUserID('mgr');
        $userType = EventLog::USER_MGR;
        if (!$LoginUserID) {
            $LoginUserID = $this->getLoginUserID('web');
            $userType = EventLog::USER_WEB;
        }
        if (!$LoginUserID) {
            $LoginUserID = 0;
            $userType = EventLog::USER_MGR;
        }

        $evtid = (int) $evtid;
        $type = (int) $type;

        // Preserve the historical fallback to error while allowing the explicit mail-sent state.
        if ($type < EventLog::TYPE_INFORMATION) {
            $type = EventLog::TYPE_INFORMATION;
        } elseif ($type > EventLog::TYPE_MAIL_SENT) {
            $type = EventLog::TYPE_ERROR;
        }

        EventLog::insert([
            'eventid' => (int) $evtid,
            'type' => $type,
            'createdon' => $_SERVER['REQUEST_TIME'] + $this->getConfig('server_offset_time'),
            'source' => $esc_source,
            'description' => $msg,
            'user' => $LoginUserID,
            'usertype' => $userType
        ]);

        $this->invokeEvent('OnLogEvent', [
            'eventid' => (int) $evtid,
            'type' => $type,
            'createdon' => $_SERVER['REQUEST_TIME'] + $this->getConfig('server_offset_time'),
            'source' => $esc_source,
            'description' => $msg,
            'user' => $LoginUserID,
            'usertype' => $userType
        ]);

        if ($type <= EventLog::TYPE_ERROR && $this->getConfig('send_errormail', '0') != '0') {
            if ($this->getConfig('send_errormail') <= $type) {
                $this->sendmail([
                    'subject' => 'Evolution CMS System Error on ' . $this->getConfig('site_name'),
                    'body' => 'Source: ' . $source . ' - The details of the error could be seen in the Evolution CMS system events log.',
                    'type' => 'text'
                ]);
            }
        }
    }

    /**
     * @param string|array $params
     * @param string $msg
     * @param array $files
     * @return bool
     * @throws Exception
     */
    public function sendmail($params = [], $msg = '', $files = [])
    {
        if (\is_scalar($params)) {
            if (!Str::contains($params, '=')) {
                if (Str::contains($params, '@')) {
                    $p['to'] = $params;
                } else {
                    $p['subject'] = $params;
                }
            } else {
                $params_array = explode(',', $params);
                foreach ($params_array as $k => $v) {
                    $k = trim($k);
                    $v = trim($v);
                    $p[$k] = $v;
                }
            }
        } else {
            $p = $params;
        }
        if (isset($p['sendto'])) {
            $p['to'] = $p['sendto'];
        }

        if (isset($p['to']) && preg_match('@^\d+$@', $p['to'])) {
            $userinfo = $this->getUserInfo($p['to']);
            $p['to'] = $userinfo['email'];
        }
        if (isset($p['from']) && preg_match('@^\d+$@', $p['from'])) {
            $userinfo = $this->getUserInfo($p['from']);
            $p['from'] = $userinfo['email'];
            $p['fromname'] = $userinfo['username'];
        }
        if ($msg === '' && !isset($p['body'])) {
            $p['body'] = $_SERVER['REQUEST_URI'] . "\n" . $_SERVER['HTTP_USER_AGENT'] . "\n" . $_SERVER['HTTP_REFERER'];
        } elseif (is_string($msg) && 0 < strlen($msg)) {
            $p['body'] = $msg;
        }

        $sendto = !isset($p['to']) ? $this->getConfig('emailsender') : $p['to'];
        $sendto = explode(',', $sendto);
        $mail = $this->getMail();
        foreach ($sendto as $address) {
            [$name, $address] = $mail->address_split($address);
            $mail->AddAddress($address, $name);
        }
        if (isset($p['cc'])) {
            $p['cc'] = explode(',', $p['cc']);
            foreach ($p['cc'] as $address) {
                [$name, $address] = $mail->address_split($address);
                $mail->AddCC($address, $name);
            }
        }
        if (isset($p['bcc'])) {
            $p['bcc'] = explode(',', $p['bcc']);
            foreach ($p['bcc'] as $address) {
                [$name, $address] = $mail->address_split($address);
                $mail->AddBCC($address, $name);
            }
        }
        if (isset($p['from']) && Str::contains($p['from'], '<') && substr($p['from'], -1) === '>') {
            [$p['fromname'], $p['from']] = $mail->address_split($p['from']);
        }
        $mail->setFrom(
            isset($p['from']) ? $p['from'] : $mail->From,
            isset($p['fromname']) ? $p['fromname'] : $this->getConfig('site_name')
        );
        $mail->Subject = (!isset($p['subject'])) ? $this->getConfig('emailsubject') : $p['subject'];
        $mail->Body = $p['body'];
        if (isset($p['type']) && $p['type'] === 'text') {
            $mail->IsHTML(false);
        }
        if (!is_array($files)) {
            $files = [];
        }
        foreach ($files as $f) {
            if (file_exists(EVO_BASE_PATH . $f) && is_file(EVO_BASE_PATH . $f) && is_readable(EVO_BASE_PATH . $f)) {
                $mail->AddAttachment(EVO_BASE_PATH . $f);
            }
        }

        return $mail->send();
    }

    /**
     * @param string $target
     * @param int $limit
     * @param int $trim
     * @throws InvalidFieldException
     * @throws TableNotDefinedException
     */
    public function rotate_log($target = 'event_log', $limit = 3000, $trim = 100)
    {
        if ($limit < $trim) {
            $trim = $limit;
        }

        $count = \DB::table($target)->count();
        $over = $count - $limit;
        if (0 < $over) {
            $trim = ($over + $trim);
            \DB::table($target)->take($trim)->delete();
        }
    }

    /**
     * Returns true if we are currently in the manager backend
     *
     * @return boolean
     */
    public function isBackend()
    {
        return (defined('IN_MANAGER_MODE') && IN_MANAGER_MODE === true);
    }

    /**
     * Returns true if we are currently in the frontend
     *
     * @return boolean
     */
    public function isFrontend()
    {
        return !$this->isBackend();
    }

    /**
     * Gets all child documents of the specified document, including those which are unpublished or deleted.
     *
     * @param int $id The Document identifier to start with
     * @param string $sort Sort field
     *                     Default: menuindex
     * @param string $dir Sort direction, ASC and DESC is possible
     *                    Default: ASC
     * @param string $fields Default: id, pagetitle, description, parent, alias, menutitle
     * @param boolean $checkAccess Default: true
     * @return array
     * @throws InvalidFieldException
     * @throws TableNotDefinedException
     * @throws UnknownFetchTypeException
     */
    public function getAllChildren($id = 0, $sort = 'menuindex', $dir = 'ASC', $fields = 'id, pagetitle, description, parent, alias, menutitle', $checkAccess = true)
    {
        $cacheKey = md5(print_r(func_get_args(), true));
        if (isset($this->tmpCache[__FUNCTION__][$cacheKey])) {
            return $this->tmpCache[__FUNCTION__][$cacheKey];
        }

        // modify field names to use sc. table reference
        $fields = 'site_content.' . implode(',site_content.', array_filter(array_map('trim', explode(',', $fields))));
        $sort = 'site_content.' . implode(',site_content.', array_filter(array_map('trim', explode(',', $sort))));
        $content = SiteContent::query()
            ->withTrashed()
            ->select(explode(',', $fields))
            ->where('site_content.parent', $id)
            ->groupBy('site_content.id')
            ->orderBy($sort, $dir);
        if ($checkAccess) {
            $content->withoutProtected();
        }
        // build query
        $resourceArray = SiteContent::toArrays($content);
        $this->tmpCache[__FUNCTION__][$cacheKey] = $resourceArray;
        return $resourceArray;

    }

    /**
     * Gets all active child documents of the specified document, i.e. those which published and not deleted.
     *
     * @param int $id The Document identifier to start with
     * @param string $sort Sort field
     *                     Default: menuindex
     * @param string $dir Sort direction, ASC and DESC is possible
     *                    Default: ASC
     * @param string $fields Default: id, pagetitle, description, parent, alias, menutitle
     * @param boolean $checkAccess Default: true
     * @return array
     * @throws InvalidFieldException
     * @throws TableNotDefinedException
     * @throws UnknownFetchTypeException
     */
    public function getActiveChildren($id = 0, $sort = 'menuindex', $dir = 'ASC', $fields = 'id, pagetitle, description, parent, alias, menutitle', $checkAccess = true)
    {
        $cacheKey = md5(print_r(func_get_args(), true));
        if (isset($this->tmpCache[__FUNCTION__][$cacheKey])) {
            return $this->tmpCache[__FUNCTION__][$cacheKey];
        }

        // modify field names to use sc. table reference
        $fields = 'site_content.' . implode(',site_content.', array_filter(array_map('trim', explode(',', $fields))));
        $sort = 'site_content.' . implode(',site_content.', array_filter(array_map('trim', explode(',', $sort))));
        $content = SiteContent::query()
            ->select(explode(',', $fields))
            ->where('site_content.parent', $id)
            ->active()
            ->groupBy('site_content.id')
            ->orderBy($sort, $dir);
        if ($checkAccess) {
            $content->withoutProtected();
        }
        // build query
        $resourceArray = SiteContent::toArrays($content);
        $this->tmpCache[__FUNCTION__][$cacheKey] = $resourceArray;
        return $resourceArray;
    }

    /**
     * getDocumentChildren
     * @param int $parentid {integer}
     * - The parent document identifier. Default: 0 (site root).
     * @param int $published {0; 1; 'all'}
     * - Document publication status. Once the parameter equals 'all', the result will be returned regardless of whether the ducuments are published or they are not. Default: 1.
     * @param int $deleted {0; 1; 'all'}
     * - Document removal status. Once the parameter equals 'all', the result will be returned regardless of whether the ducuments are deleted or they are not. Default: 0.
     * @param string $fields {comma separated string; '*'}
     * - Comma separated list of document fields to get. Default: '*' (all fields).
     * @param string $where {string}
     * - Where condition in SQL style. Should include a leading 'AND '. Default: ''.
     * @param string $sort {comma separated string}
     * - Should be a comma-separated list of field names on which to sort. Default: 'menuindex'.
     * @param string $dir {'ASC'; 'DESC'}
     * - Sort direction, ASC and DESC is possible. Default: 'ASC'.
     * @param string $limit {string}
     * - Should be a valid SQL LIMIT clause without the 'LIMIT ' i.e. just include the numbers as a string. Default: Empty string (no limit).
     * @param boolean $checkAccess Default: true
     * @return array|mixed {array; false} - Result array, or false. - Result array, or false.
     * @throws InvalidFieldException
     * @throws TableNotDefinedException
     * @throws UnknownFetchTypeException
     * @version 1.1.1 (2014-02-19)
     *
     * @desc Returns the children of the selected document/folder as an associative array.
     *
     */
    public function getDocumentChildren(
        $parentid = 0,
        $published = 1,
        $deleted = 0,
        $fields = '*',
        $where = '',
        $sort = 'menuindex',
        $dir = 'ASC',
        $limit = '',
        $checkAccess = true
    )
    {
        $cacheKey = md5(print_r(func_get_args(), true));
        if (isset($this->tmpCache[__FUNCTION__][$cacheKey])) {
            return $this->tmpCache[__FUNCTION__][$cacheKey];
        }

        $documentChildren = SiteContent::query()->withTrashed()->where('site_content.parent', $parentid);

        if ($published !== 'all') {
            $documentChildren = $documentChildren->where('site_content.published', $published);
        }
        if ($deleted !== 'all') {
            $documentChildren = $documentChildren->where('site_content.deleted', $deleted);
        }

        if (is_string($where) && $where != '') {
            $documentChildren = $documentChildren->whereRaw($where);
        } elseif (is_array($where)) {
            $documentChildren = $documentChildren->where($where);
        }
        if (!is_array($fields)) {
            $fields = array_filter(array_map('trim', explode(',', $fields)));
            $fields = array_map(fn($value): string => (strpos($value, '.') === false ? 'site_content.' . $value : $value), $fields);
            $documentChildren = $documentChildren->select($fields);
        }
        // modify field names to use sc. table reference
        if ($sort != '') {
            $sort = array_filter(array_map('trim', explode(',', $sort)));
            foreach ($sort as $item) {
                $documentChildren = $documentChildren->orderBy($item, $dir);
            }
        }

        if ($checkAccess) {
            $documentChildren->withoutProtected();
        }

        if (is_numeric($limit)) {
            $documentChildren = $documentChildren->take($limit);
        }
        $resourceArray = SiteContent::toArrays($documentChildren);

        $this->tmpCache[__FUNCTION__][$cacheKey] = $resourceArray;

        return $resourceArray;
    }

    /**
     * getDocuments
     * @param array $ids {array; comma separated string}
     * - Documents Ids to get. @required
     * @param int $published {0; 1; 'all'}
     * - Documents publication status. Once the parameter equals 'all', the result will be returned regardless of whether the documents are published or they are not. Default: 1.
     * @param int $deleted {0; 1; 'all'}
     * - Documents removal status. Once the parameter equals 'all', the result will be returned regardless of whether the documents are deleted or they are not. Default: 0.
     * @param string $fields {comma separated string; '*'}
     * - Documents fields to get. Default: '*'.
     * @param string $where {string}
     * - SQL WHERE clause. Default: ''.
     * @param string $sort {comma separated string}
     * - A comma-separated list of field names to sort by. Default: 'menuindex'.
     * @param string $dir {'ASC'; 'DESC'}
     * - Sorting direction. Default: 'ASC'.
     * @param string $limit {string}
     * - SQL LIMIT (without 'LIMIT '). An empty string means no limit. Default: ''.
     * @param boolean $checkAccess Default: true
     * @return array|bool|mixed {array; false} - Result array with documents, or false. - Result array with documents, or false.
     * @throws InvalidFieldException
     * @throws TableNotDefinedException
     * @throws UnknownFetchTypeException
     * @version 1.1.1 (2013-02-19)
     *
     * @desc Returns required documents (their fields).
     *
     */
    public function getDocuments(
        $ids = [],
        $published = 1,
        $deleted = 0,
        $fields = '*',
        $where = '',
        $sort = 'menuindex',
        $dir = 'ASC',
        $limit = '',
        $checkAccess = true
    )
    {

        $cacheKey = md5(print_r(func_get_args(), true));
        if (isset($this->tmpCache[__FUNCTION__][$cacheKey])) {
            return $this->tmpCache[__FUNCTION__][$cacheKey];
        }

        $documentChildren = SiteContent::query()->withTrashed()->whereIn('site_content.id', $ids);
        if ($published !== 'all') {
            $documentChildren = $documentChildren->where('site_content.published', $published);
        }
        if ($deleted !== 'all') {
            $documentChildren = $documentChildren->where('site_content.deleted', $deleted);
        }

        if (is_string($where) && $where != '') {
            $documentChildren = $documentChildren->whereRaw($where);
        } elseif (is_array($where)) {
            $documentChildren = $documentChildren->where($where);
        }
        if (!is_array($fields)) {
            $arr = array_filter(array_map('trim', explode(',', $fields)));
            $new_arr = [];
            foreach ($arr as $item) {
                if (stristr($item, '.') === false) {
                    $new_arr[] = 'site_content.' . $item;
                } else
                    $new_arr[] = $item;

            }
            $documentChildren = $documentChildren->select($new_arr);
        }
        // modify field names to use sc. table reference
        if ($sort != '') {
            $sort = array_filter(array_map('trim', explode(',', $sort)));
            foreach ($sort as $item)
                $documentChildren = $documentChildren->orderBy($item, $dir);
        }

        if ($checkAccess) {
            $documentChildren->withoutProtected();
        }

        if (is_numeric($limit)) {
            $documentChildren = $documentChildren->take($limit);
        }
        $resourceArray = SiteContent::toArrays($documentChildren);

        $this->tmpCache[__FUNCTION__][$cacheKey] = $resourceArray;

        return $resourceArray;
    }

    /**
     * getDocument
     * @param int $id {integer}
     * - Id of a document which data has to be gained. @required
     * @param string $fields {comma separated string; '*'}
     * - Comma separated list of document fields to get. Default: '*'.
     * @param int $published {0; 1; 'all'}
     * - Document publication status. Once the parameter equals 'all', the result will be returned regardless of whether the documents are published or they are not. Default: false.
     * @param int $deleted {0; 1; 'all'}
     * - Document removal status. Once the parameter equals 'all', the result will be returned regardless of whether the documents are deleted or they are not. Default: 0.
     * @param boolean $checkAccess Default: true
     * @return bool {array; false} - Result array with fields or false.
     * - Result array with fields or false.
     * @throws InvalidFieldException
     * @throws TableNotDefinedException
     * @throws UnknownFetchTypeException
     * @version 1.0.1 (2014-02-19)
     *
     * @desc Returns required fields of a document.
     *
     */
    public function getDocument($id = 0, $fields = '*', $published = 1, $deleted = 0, bool $checkAccess = true)
    {
        if ($id == 0) {
            return false;
        }

        $docs = $this->getDocuments([$id], $published, $deleted, $fields, '', '', '', 1, $checkAccess);

        if ($docs != false) {
            return $docs[0];
        }

        return false;
    }

    /**
     * @param string $field
     * @param string $docid
     * @return bool|mixed
     * @throws InvalidFieldException
     * @throws TableNotDefinedException
     * @throws \AgelxNash\Modx\Evo\Database\Exceptions\Exception
     */
    public function getField($field = 'content', $docid = '')
    {
        if (empty($docid) && isset($this->documentIdentifier)) {
            $docid = $this->documentIdentifier;
        } elseif (!preg_match('@^\d+$@', $docid)) {
            $docid = UrlProcessor::getIdFromAlias($docid);
        }

        if (empty($docid)) {
            return false;
        }

        $cacheKey = md5(print_r(func_get_args(), true));
        if (isset($this->tmpCache[__FUNCTION__][$cacheKey])) {
            return $this->tmpCache[__FUNCTION__][$cacheKey];
        }

        $doc = $this->getDocumentObject('id', $docid);
        if (is_array($doc[$field])) {
            $tvs = $this->getTemplateVarOutput($field, $docid, 1);
            $content = $tvs[$field];
        } else {
            $content = $doc[$field];
        }

        $this->tmpCache[__FUNCTION__][$cacheKey] = $content;

        return $content;
    }

    /**
     * Returns the page information as database row, the type of result is
     * defined with the parameter $rowMode
     *
     * @param int $pageid The parent document identifier
     *                    Default: -1 (no result)
     * @param int $active Should we fetch only published and undeleted documents/resources?
     *                     1 = yes, 0 = no
     *                     Default: 1
     * @param string $fields List of fields
     *                       Default: id, pagetitle, description, alias
     * @param boolean $checkAccess Default: true
     * @return boolean|array
     * @throws InvalidFieldException
     * @throws TableNotDefinedException
     */
    public function getPageInfo($pageid = -1, $active = 1, $fields = 'site_content.id, site_content.pagetitle, site_content.description, site_content.alias', $checkAccess = true)
    {

        $cacheKey = md5(print_r(func_get_args(), true));
        if (isset($this->tmpCache[__FUNCTION__][$cacheKey])) {
            return $this->tmpCache[__FUNCTION__][$cacheKey];
        }

        if ($pageid == 0) {
            return false;
        }

        $fields = array_filter(array_map('trim', explode(',', $fields)));
        foreach ($fields as $key => $value) {
            if (stristr($value, '.') === false) {
                $fields[$key] = 'site_content.' . $value;
            }
        }
        $pageInfo = SiteContent::query()->select($fields)
            ->where('site_content.id', $pageid);
        if ($active == 1) {
            $pageInfo = $pageInfo->where('site_content.published', 1)->where('site_content.deleted', 0);
        }
        if ($checkAccess) {
            $pageInfo->withoutProtected();
        }
        $pageInfo = $pageInfo->first();
        if (!is_null($pageInfo)) {
            $pageInfo = $pageInfo->toArray();
        }


        $this->tmpCache[__FUNCTION__][$cacheKey] = $pageInfo;

        return $pageInfo;
    }

    /**
     * Returns the parent document/resource of the given docid
     *
     * @param int $pid The parent docid. If -1, then fetch the current document/resource's parent
     *                 Default: -1
     * @param int $active Should we fetch only published and undeleted documents/resources?
     *                     1 = yes, 0 = no
     *                     Default: 1
     * @param string $fields List of fields
     *                       Default: id, pagetitle, description, alias
     * @param boolean $checkAccess true
     * @return boolean|array
     * @throws InvalidFieldException
     * @throws TableNotDefinedException
     */
    public function getParent($pid = -1, $active = 1, $fields = 'id, pagetitle, description, alias, parent', $checkAccess = true)
    {
        if ($pid == -1) {
            $pid = $this->documentObject['parent'];

            return ($pid == 0) ? false : $this->getPageInfo($pid, $active, $fields, $checkAccess);
        }

        if ($pid == 0) {
            return false;
        }

        // first get the child document
        $child = $this->getPageInfo($pid, $active, "parent", $checkAccess);
        // now return the child's parent
        $pid = ($child['parent']) ? $child['parent'] : 0;

        return ($pid == 0) ? false : $this->getPageInfo($pid, $active, $fields, $checkAccess);
    }

    /**
     * Returns the id of the current snippet.
     *
     * @return int
     * @throws InvalidFieldException
     * @throws TableNotDefinedException
     */
    public function getSnippetId()
    {
        if ($this->currentSnippet) {
            $snippetId = \EvolutionCMS\Models\SiteSnippet::select('id')->where('name', $this->currentSnippet)->first()->id;
            if ($snippetId) {
                return $snippetId;
            }
        }

        return 0;
    }

    /**
     * Returns the name of the current snippet.
     *
     * @return string
     */
    public function getSnippetName()
    {
        return $this->currentSnippet;
    }

    /**
     * Clear the cache of MODX.
     *
     * @param string|array $type '' page caches, 'full', 'document' (no opcache reset / compiled views), a document id
     *                           (its page caches only) or a list of these
     * @param bool $report
     * @return void
     */
    public function clearCache($type = '', $report = false)
    {
        // a list, or a listener that clears again, is reported by the outermost call alone
        if ($this->cacheCleared !== null) {
            $this->clearCacheOf($type, $report);

            return;
        }

        $this->cacheCleared = [];
        try {
            $this->clearCacheOf($type, $report);
            $cleared = $this->cacheCleared;
            $documentIds = array_filter($cleared, 'is_int');
            $allPages = count($documentIds) !== count($cleared);
            $this->invokeEvent('OnCacheCleared', [
                'types' => $cleared,
                // every page cache went with a type that is not an id ('', 'full', 'document' ...)
                'all_pages' => $allPages,
                'ids' => $allPages ? [] : array_values(array_unique($documentIds)),
            ]);
        } finally {
            $this->cacheCleared = null;
        }
    }

    /**
     * @param string|array $type see clearCache()
     */
    protected function clearCacheOf($type, $report): void
    {
        $cache_dir = $this->bootstrapPath();
        // bootstrapPath() has no trailing separator; page cache files are named inside that folder
        $page_dir = rtrim($cache_dir, '/\\') . DIRECTORY_SEPARATOR;

        if (is_array($type)) {
            foreach ($type as $_) {
                $this->clearCacheOf($_, $report);
            }

            return;
        }

        $isPage = is_scalar($type) && preg_match('@^[1-9]\d*$@', (string) $type);
        $this->cacheCleared[] = $isPage ? (int) $type : (is_scalar($type) ? (string) $type : '');

        /*$this['command.view.clear']->handle();*/
        $path = $type === 'document' || $isPage ? '' : $this['config']['view.compiled'];
        if ($path) {
            foreach ($this['files']->glob("{$path}/*") as $view) {
                $this['files']->delete($view);
            }
        }

        if ($type === 'full') {
            $sync = new Legacy\Cache();
            $sync->setCachepath($cache_dir);
            $sync->setReport($report);
            $sync->emptyCache();
            Bootstrap\EnvCacheLoader::invalidate(EVO_BASE_PATH);
        } elseif ($type === 'document') {
            $sync = new Legacy\Cache();
            $sync->setCachepath($cache_dir);
            // a manager request gets its answer first, the file rebuild follows once the response is out
            $sync->refreshDocumentCache($this, $this->isBackend() && !is_cli());
        } elseif ($isPage) {
            // Every variant of the page: "docid_<id>" and, with cache_type 2, "docid_<id>_<hash of $_GET>".
            // makePageCacheKey() is not asked: it hashes the $_GET of the request that clears.
            $files = glob($page_dir . 'docid_' . $type . '_*.pageCache.php') ?: [];
            $files[] = $page_dir . 'docid_' . $type . '.pageCache.php';
            // a key set by setSystemCacheKey() or OnMakePageCacheKey need not carry the id; the current page's is known
            if ((string) $this->documentIdentifier === (string) $type
                && !empty($this->cacheKey) && is_scalar($this->cacheKey)
            ) {
                $files[] = $this->getHashFile($this->cacheKey);
            }
            foreach (array_unique($files) as $file) {
                if (!is_file($file)) {
                    continue;
                }
                unlink($file);
            }
        } else {
            foreach (glob($page_dir . '*.pageCache.php') ?: [] as $file) {
                if (!is_file($file)) {
                    continue;
                }
                unlink($file);
            }
        }
    }

    /**
     * @deprecated use UrlProcessor::makeUrl()
     */
    public function makeUrl($id, $alias = '', $args = '', $scheme = '')
    {
        return UrlProcessor::makeUrl((int) $id, $alias, $args, $scheme);
    }

    /**
     * @deprecated use UrlProcessor::getAliasListing()
     */
    public function getAliasListing($id)
    {
        return UrlProcessor::getAliasListing($id);
    }

    /**
     * Returns the Evolution CMS version information as version, branch, release date and full application name.
     *
     * @param null $data
     * @return string|array
     */

    public function getVersionData($data = null)
    {
        if (empty($this->version) || !is_array($this->version)) {
            //include for compatibility modx version < 1.0.10
            $version = include EVO_CORE_PATH . 'factory/version.php';
            $this->version = $version;
            $this->version['new_version'] = $this->getConfig('newversiontext', '');
        }
        return ($data !== null && \is_array($this->version) && isset($this->version[$data])) ?
            $this->version[$data] : $this->version;
    }

    /**
     * Executes a snippet.
     *
     * @param string $snippetName
     * @param array $params Default: Empty array
     * @param int $cacheTime
     * @param string $cacheKey
     * @return string
     */
    public function runSnippet($snippetName, $params = [], $cacheTime = false, $cacheKey = false)
    {
        if (
            is_numeric($cacheTime)
            && $this->getConfig('enable_cache')
        ) {
            $arrPlaceholderCheck = $this->placeholders;
            if (!is_string($cacheKey)) {
                $getParams = $_GET;
                ksort($getParams);
                ksort($params);
                $cacheKey = md5(json_encode($getParams) . $snippetName . json_encode($params));
            }
            $return = Cache::get($cacheKey);
            if (!is_null($return)) {
                $arrPlaceholderFromSnippet = Cache::get($cacheKey . '_placeholders');
                $this->toPlaceholders($arrPlaceholderFromSnippet);
                return $return;
            }
        }
        $this->loadManagerThemeForElement($snippetName);
        if (array_key_exists($snippetName, $this->snippetCache)) {
            $snippet = $this->snippetCache[$snippetName];
            $properties = !empty($this->snippetCache[$snippetName . "Props"]) ? $this->snippetCache[$snippetName . "Props"] : '';
        } else { // not in cache so let's check the db
            $snippetObject = $this->getSnippetFromDatabase($snippetName);
            if ($snippetObject['content'] === null) {
                $snippet = $this->snippetCache[$snippetName] = "return false;";
            } else {
                $snippet = $this->snippetCache[$snippetName] = $snippetObject['content'];
            }
            $properties = $this->snippetCache[$snippetName . "Props"] = $snippetObject['properties'];
        }
        // load default params/properties
        $parameters = $this->parseProperties($properties, $snippetName, 'snippet');
        $parameters = array_merge($parameters, $params);

        // run snippet
        $result = $this->evalSnippet($snippet, $parameters);
        if (
            is_numeric($cacheTime)
            && $this->getConfig('enable_cache')
        ) {
            if ($cacheTime != 0) {
                Cache::put($cacheKey, $result, $cacheTime);
            } else {
                Cache::forever($cacheKey, $result);
            }

            if (!empty($this->placeholders)) {
                $arrPlaceholderCheckAfterSnippet = $this->placeholders;
                $arrPlaceholderFromSnippet = array_diff($arrPlaceholderCheckAfterSnippet, $arrPlaceholderCheck);

                if ($cacheTime != 0) {
                    Cache::put($cacheKey . '_placeholders', $arrPlaceholderFromSnippet, $cacheTime);
                } else {
                    Cache::forever($cacheKey . '_placeholders', $arrPlaceholderFromSnippet);
                }
            }
        }
        return $result;
    }

    /**
     * Returns the chunk content for the given chunk name
     *
     * @param string $chunkName
     * @return boolean|string
     */
    public function getChunk($chunkName)
    {
        $out = null;
        if (empty($chunkName)) {
            // nop
        } elseif ($this->isChunkProcessor('DLTemplate')) {
            $out = app('DLTemplate')->getChunk($chunkName);
        } elseif (isset($this->chunkCache[$chunkName])) {
            $out = $this->chunkCache[$chunkName];
        } elseif (stripos($chunkName, '@FILE') === 0) {
            $out = $this->chunkCache[$chunkName] = $this->atBindFileContent($chunkName);
        } else {
            $out = app('DLTemplate')->getBaseChunk($chunkName);
        }
        return $out;
    }

    /**
     * Load virtual manager snippets and chunks when their namespace is requested.
     *
     * @param mixed $name Element name supplied by the parser or snippet runner.
     * @since 3.5.9
     */
    public function loadManagerThemeForElement($name): void
    {
        if (is_string($name) && str_starts_with($name, 'manager#') && !$this->resolved('ManagerTheme')) {
            $this['ManagerTheme'];
        }
    }

    /**
     * @param string|object $processor
     * @return bool
     */
    public function isChunkProcessor($processor)
    {
        $value = (string) $this->getConfig('chunk_processor');
        if (is_object($processor)) {
            $processor = get_class($processor);
        }
        return is_scalar($processor) && mb_strtolower($value) === mb_strtolower($processor) && class_exists($processor, false);
    }

    /**
     * parseText
     * @param string $tpl
     * @param array $ph
     * @param string $left
     * @param string $right
     * @param bool $execModifier
     * @return string {string} - Parsed text.
     * - Parsed text.
     * @version 1.0 (2013-10-17)
     *
     * @desc Replaces placeholders in text with required values.
     *
     * @internal param $chunk {string} - String to parse. - String to parse. @required
     * @internal param $chunkArr {array} - Array of values. Key — placeholder name, value — value. - Array of values. Key — placeholder name, value — value. @required
     * @internal param $prefix {string} - Placeholders prefix. Default: '[+'. - Placeholders prefix. Default: '[+'.
     * @internal param $suffix {string} - Placeholders suffix. Default: '+]'. - Placeholders suffix. Default: '+]'.
     *
     */
    public function parseText($tpl = '', $ph = [], $left = '[+', $right = '+]', $execModifier = true)
    {
        if (empty($ph) || empty($tpl)) {
            return $tpl;
        }

        if ($this->getConfig('enable_at_syntax')) {
            if (stripos($tpl, '<@LITERAL>') !== false) {
                $tpl = $this->escapeLiteralTagsContent($tpl);
            }
        }

        $matches = $this->getTagsFromContent($tpl, $left, $right);
        if (empty($matches)) {
            return $tpl;
        }
        foreach ($matches[1] as $i => $key) {
            if (strpos($key, ':') !== false && $execModifier) {
                [$key, $modifiers] = $this->splitKeyAndFilter($key);
            } else {
                $modifiers = false;
            }

            //          if(!isset($ph[$key])) continue;
            if (!array_key_exists($key, $ph)) {
                continue;
            } //NULL values must be saved in placeholders, if we got them from database string

            $value = $ph[$key];

            $s = &$matches[0][$i];
            if ($modifiers !== false) {
                if (strpos($modifiers, $left) !== false) {
                    $modifiers = $this->parseText($modifiers, $ph, $left, $right);
                }
                $value = $this->applyFilter($value, $modifiers, $key);
            }
            if (strpos($tpl, $s) !== false) {
                $tpl = str_replace($s, $value, $tpl);
            } elseif ($this->debug) {
                $this->addLog('parseText parse error', $_SERVER['REQUEST_URI'] . $s, 2);
            }
        }

        return $tpl;
    }

    /**
     * parseChunk
     * @param $chunkName {string} - Name of chunk to parse. @required
     * @param $chunkArr {array} - Array of values. Key — placeholder name, value — value. @required
     * @param string $prefix {string}
     * - Placeholders prefix. Default: '{'.
     * @param string $suffix {string}
     * - Placeholders suffix. Default: '}'.
     * @return bool|mixed|string {string; false} - Parsed chunk or false if $chunkArr is not array.
     * - Parsed chunk or false if $chunkArr is not array.
     * @version 1.1 (2013-10-17)
     *
     * @desc Replaces placeholders in a chunk with required values.
     *
     */
    public function parseChunk($chunkName, $chunkArr, $prefix = '{', $suffix = '}')
    {
        //TODO: Wouldn't it be more practical to return the contents of a chunk instead of false?
        if (!is_array($chunkArr)) {
            return false;
        }

        return $prefix === '[+' && $suffix === '+]' && $this->isChunkProcessor('DLTemplate') ?
            app('DLTemplate')->parseChunk($chunkName, $chunkArr) :
            $this->parseText($this->getChunk($chunkName), $chunkArr, $prefix, $suffix);
    }

    /**
     * getTpl
     * get template for snippets
     *
     * Security: $tpl must come from the site's own configuration (snippet call parameters an
     * administrator wrote), never from the request or from a field an editor can change. Nothing
     * in core calls this method, but extras do, and its bindings are not restricted:
     * - @FILE reads any file the PHP process can read, `..` included - it does not go through
     *   atBindFileContent(), which @FILE in templates and TVs uses to stay inside the site and
     *   away from manager/, core/ and secrets;
     * - @SELECT runs its argument as raw SQL.
     * A snippet that passes user input on should resolve the template itself (getChunk(), or
     * atBindFileContent() for files) instead of handing the value to getTpl().
     *
     * @param $tpl {string}
     * @return bool|string {string}
     * @throws InvalidFieldException
     * @throws TableNotDefinedException
     * @throws UnknownFetchTypeException
     * @throws \AgelxNash\Modx\Evo\Database\Exceptions\Exception
     */
    public function getTpl($tpl)
    {
        $template = $tpl;
        $command = '';
        if (preg_match("/^@([^:\s]+)[:\s]+(.+)$/s", trim($tpl), $match)) {
            $command = strtoupper($match[1]);
            $template = $match[2];
        }
        switch ($command) {
            case 'CODE':
                break;
            case 'FILE':
                $template = file_get_contents(EVO_BASE_PATH . $template);
                break;
            case 'CHUNK':
                $template = $this->getChunk($template);
                break;
            case 'DOCUMENT':
                $doc = $this->getDocument($template, 'content', 'all');
                $template = $doc['content'];
                break;
            case 'SELECT':
                $this->getDatabase()->getValue($this->getDatabase()->query("SELECT {$template}"));
                break;
            default:
                if (!($template = $this->getChunk($tpl))) {
                    $template = $tpl;
                }
        }
        return $template;
    }

    /**
     * Returns the timestamp in the date format defined in $this->config['datetime_format']
     *
     * @param int $timestamp Default: 0
     * @param string $mode Default: Empty string (adds the time as below). Can also be 'dateOnly' for no time or 'formatOnly' to get the datetime_format string.
     * @return string
     */
    public function toDateFormat($timestamp = 0, $mode = '')
    {
        $strTime = '-';

        if (is_null($timestamp)) {
            $timestamp = '';
        } else {
            $timestamp = trim($timestamp);
        }

        if ($mode !== 'formatOnly' && empty($timestamp)) {
            return $strTime;
        }

        $timestamp = (int) $timestamp;

        switch ($this->getConfig('datetime_format')) {
            case 'YYYY/mm/dd':
                $dateFormat = 'Y/m/d';
                break;
            case 'dd-mm-YYYY':
                $dateFormat = 'd-m-Y';
                break;
            case 'mm/dd/YYYY':
                $dateFormat = 'm/d/Y';
                break;
        }

        // UTC (+ the numeric server_offset_time), or the site timezone when the offset is automatic
        $timezone = $this->timestampTimezone();
        if (empty($mode)) {
            $strTime = Carbon::createFromTimestamp($timestamp, $timezone)->format($dateFormat . ' H:i:s');
        } elseif ($mode === 'dateOnly') {
            $strTime = Carbon::createFromTimestamp($timestamp, $timezone)->format($dateFormat);
        } elseif ($mode === 'timeOnly') {
            $strTime = Carbon::createFromTimestamp($timestamp, $timezone)->format('H:i:s');
        } elseif ($mode === 'formatOnly') {
            $strTime = $dateFormat;
        }

        return $strTime;
    }

    /**
     * Make a timestamp from a string corresponding to the format in $this->config['datetime_format']
     *
     * @param string $str
     * @return string
     */
    public function toTimeStamp($str)
    {
        $str = trim($str);
        if (empty($str)) {
            return '';
        }

        switch ($this->getConfig('datetime_format')) {
            case 'YYYY/mm/dd':
                if (!preg_match('/^\d{4}\/\d{2}\/\d{2}[\d :]*$/', $str)) {
                    return '';
                }
                [$Y, $m, $d, $H, $M, $S] = sscanf($str, '%4d/%2d/%2d %2d:%2d:%2d');
                break;
            case 'dd-mm-YYYY':
                if (!preg_match('/^\d{2}-\d{2}-\d{4}[\d :]*$/', $str)) {
                    return '';
                }
                [$d, $m, $Y, $H, $M, $S] = sscanf($str, '%2d-%2d-%4d %2d:%2d:%2d');
                break;
            case 'mm/dd/YYYY':
                if (!preg_match('/^\d{2}\/\d{2}\/\d{4}[\d :]*$/', $str)) {
                    return '';
                }
                [$m, $d, $Y, $H, $M, $S] = sscanf($str, '%2d/%2d/%4d %2d:%2d:%2d');
                break;
            /*
            case 'dd-mmm-YYYY':
                if (!preg_match('/^[0-9]{2}-[0-9a-z]+-[0-9]{4}[0-9 :]*$/i', $str)) {return '';}
                list ($m, $d, $Y, $H, $M, $S) = sscanf($str, '%2d-%3s-%4d %2d:%2d:%2d');
                break;
            */
        }
        if (!$H && !$M && !$S) {
            $H = 0;
            $M = 0;
            $S = 0;
        }
        // the zone toDateFormat() shows in, so that a date reads back as typed
        $timeStamp = $this->usesAutomaticServerOffset()
            ? Carbon::create($Y, $m, $d, $H, $M, $S, $this->timestampTimezone())->getTimestamp()
            : gmmktime($H, $M, $S, $m, $d, $Y);
        $timeStamp = (int) $timeStamp;
        return $timeStamp;
    }

    /**
     * Get the TVs of a document's children. Returns an array where each element represents one child doc.
     *
     * Ignores deleted children. Gets all children - there is no where clause available.
     *
     * @param int $parentid The parent docid
     *                 Default: 0 (site root)
     * @param array $tvidnames . Which TVs to fetch - Can relate to the TV ids in the db (array elements should be numeric only)
     *                                               or the TV names (array elements should be names only)
     *                      Default: Empty array
     * @param int $published Whether published or unpublished documents are in the result
     *                      Default: 1
     * @param string $docsort How to sort the result array (field)
     *                      Default: menuindex
     * @param ASC|string $docsortdir How to sort the result array (direction)
     *                      Default: ASC
     * @param string $tvfields Fields to fetch from site_tmplvars, default '*'
     *                      Default: *
     * @param string $tvsort How to sort each element of the result array i.e. how to sort the TVs (field)
     *                      Default: rank
     * @param string $tvsortdir How to sort each element of the result array i.e. how to sort the TVs (direction)
     *                      Default: ASC
     * @param boolean $checkAccess Default: true
     * @return array|bool
     * @throws InvalidFieldException
     * @throws TableNotDefinedException
     * @throws UnknownFetchTypeException
     */
    public function getDocumentChildrenTVars($parentid = 0, $tvidnames = [], $published = 1, $docsort = "menuindex", $docsortdir = "ASC", $tvfields = "*", $tvsort = "rank", $tvsortdir = "ASC", $checkAccess = true)
    {
        $docs = $this->getDocumentChildren($parentid, $published, 0, '*', '', $docsort, $docsortdir, '', $checkAccess);
        if (!$docs) {
            return false;
        }

        $result = [];
        // get user defined template variables
        if ($tvfields) {
            $_ = array_filter(array_map('trim', explode(',', $tvfields)));
            foreach ($_ as $i => $v) {
                if ($v === 'value') {
                    unset($_[$i]);
                } elseif (preg_match('/^(\w+|\*)$/D', $v)) {
                    $_[$i] = 'tv.' . $v;
                } else {
                    unset($_[$i]);
                }
            }
            $fields = $_ ? implode(',', $_) : 'tv.*';
        } else {
            $fields = "tv.*";
        }

        $tvsortdir = strtoupper(trim((string)$tvsortdir)) === 'DESC' ? 'DESC' : 'ASC';
        $tvsort = array_filter(array_map('trim', explode(',', (string)$tvsort)), function ($v) {
            return preg_match('/^\w+$/D', $v);
        });
        $tvsort = $tvsort ? 'tv.' . implode(',tv.', $tvsort) : '';
        if ($tvidnames === "*") {
            $query = "tv.id<>0";
        } else {
            $query = (is_numeric($tvidnames[0]) ? "tv.id" : "tv.name") . " IN ('" . implode("','", $this->db->escape($tvidnames)) . "')";
        }

        foreach ($docs as $doc) {
            $docid = $doc['id'];
            $rs = $this->db->select("{$fields}, IF(tvc.value!='',tvc.value,tv.default_text) as value ",
                $this->db->getFullTableName('site_tmplvars') . " tv
                        INNER JOIN " . $this->db->getFullTableName('site_tmplvar_templates')
                . " tvtpl ON tvtpl.tmplvarid = tv.id
                        LEFT JOIN " . $this->db->getFullTableName('site_tmplvar_contentvalues')
                . " tvc ON tvc.tmplvarid=tv.id AND tvc.contentid='{$docid}'",
                "{$query} AND tvtpl.templateid = '{$doc['template']}'",
                ($tvsort ? "{$tvsort} {$tvsortdir}" : "")
            );
            $tvs = $this->db->makeArray($rs);

            // get default/built-in template variables
            ksort($doc);
            foreach ($doc as $key => $value) {
                if ($tvidnames == '*' || in_array($key, $tvidnames)) {
                    $tvs[] = ['name' => $key, 'value' => $value];
                }
            }
            if (is_array($tvs) && count($tvs)) {
                $result[] = $tvs;
            }
        }
        return $result;
    }

    /**
     * getDocumentChildrenTVarOutput
     * @param int $parentid {integer}
     * - Id of parent document. Default: 0 (site root).
     * @param array $tvidnames {array; '*'}
     * - Which TVs to fetch. In the form expected by getTemplateVarOutput(). Default: array().
     * @param int $published {0; 1; 'all'}
     * - Document publication status. Once the parameter equals 'all', the result will be returned regardless of whether the ducuments are published or they are not. Default: 1.
     * @param string $sortBy {string}
     * - How to sort the result array (field). Default: 'menuindex'.
     * @param string $sortDir {'ASC'; 'DESC'}
     * - How to sort the result array (direction). Default: 'ASC'.
     * @param string $where {string}
     * - SQL WHERE condition (use only document fields, not TV). Default: ''.
     * @param string $resultKey {string; false}
     * - Field, which values are keys into result array. Use the “false”, that result array keys just will be numbered. Default: 'id'.
     * @return array|bool
     * - Result array, or false.
     * @throws InvalidFieldException
     * @throws TableNotDefinedException
     * @throws UnknownFetchTypeException
     * @version 1.1 (2014-02-19)
     *
     * @desc Returns an array where each element represents one child doc and contains the result from getTemplateVarOutput().
     */
    public function getDocumentChildrenTVarOutput($parentid = 0, $tvidnames = [], $published = 1, $sortBy = 'menuindex', $sortDir = 'ASC', $where = '', $resultKey = 'id', $checkAccess = true)
    {
        $docs = $this->getDocumentChildren($parentid, $published, 0, 'site_content.id', $where, $sortBy, $sortDir, '', $checkAccess);

        if (!$docs) {
            return false;
        }

        $result = [];

        $unsetResultKey = false;

        if ($resultKey !== false) {
            if (is_array($tvidnames)) {
                if (count($tvidnames) != 0 && !in_array($resultKey, $tvidnames)) {
                    $tvidnames[] = $resultKey;
                    $unsetResultKey = true;
                }
            } else if ($tvidnames !== '*' && $tvidnames != $resultKey) {
                $tvidnames = [$tvidnames, $resultKey];
                $unsetResultKey = true;
            }
        }

        foreach ($docs as $iValue) {
            $tvs = $this->getTemplateVarOutput($tvidnames, $iValue['id'], $published);

            if ($tvs) {
                if ($resultKey !== false && array_key_exists($resultKey, $tvs)) {
                    $result[$tvs[$resultKey]] = $tvs;

                    if ($unsetResultKey) {
                        unset($result[$tvs[$resultKey]][$resultKey]);
                    }
                } else {
                    $result[] = $tvs;
                }
            }
        }

        return $result;
    }

    /**
     * Modified by Raymond for TV - Orig Modified by Apodigm - DocVars
     * Returns a single site_content field or TV record from the db.
     *
     * If a site content field the result is an associative array of 'name' and 'value'.
     *
     * If a TV the result is an array representing a db row including the fields specified in $fields.
     *
     * @param string $idname Can be a TV id or name
     * @param string $fields Fields to fetch from site_tmplvars. Default: *
     * @param string|type $docid Docid. Defaults to empty string which indicates the current document.
     * @param int $published Whether published or unpublished documents are in the result
     *                        Default: 1
     * @param boolean $checkAccess Default: true
     * @return bool
     */
    public function getTemplateVar($idname = "", $fields = "*", $docid = "", $published = 1, $checkAccess = true)
    {
        if ($idname == "") {
            return false;
        }

        $result = $this->getTemplateVars([$idname], $fields, $docid, $published, "", "", $checkAccess); //remove sorting for speed
        return ($result != false) ? $result[0] : false;
    }

    /**
     * getTemplateVars
     * @param string|array $idnames {array; '*'} - Which TVs to fetch. Can relate to the TV ids in the db (array elements should be numeric only) or the TV names (array elements should be names only). @required
     * @param string|array $fields {comma separated string; '*'} - Fields names in the TV table of MODx database. Default: '*'
     * @param int|string $docid {integer; ''} - Id of a document to get. Default: an empty string which indicates the current document.
     * @param int|string $published {0; 1; 'all'} - Document publication status. Once the parameter equals 'all', the result will be returned regardless of whether the ducuments are published or they are not. Default: 1.
     * @param string $sort {comma separated string} - Fields of the TV table to sort by. Default: 'rank'.
     * @param string $dir {'ASC'; 'DESC'} - How to sort the result array (direction). Default: 'ASC'.
     * @param boolean $checkAccess Default: true
     * @return array|bool Result array, or false.
     * @throws InvalidFieldException
     * @throws TableNotDefinedException
     * @throws UnknownFetchTypeException
     * @version 1.0.1 (2014-02-19)
     *
     * @desc Returns an array of site_content field fields and/or TV records from the db.
     * Elements representing a site content field consist of an associative array of 'name' and 'value'.
     * Elements representing a TV consist of an array representing a db row including the fields specified in $fields.
     *
     */
    public function getTemplateVars($idnames = [], $fields = '*', $docid = '', $published = 1, $sort = 'rank', $dir = 'ASC', $checkAccess = true)
    {
        $cached = &$this->templateVarsCache;
        $cacheKey = md5(print_r(func_get_args(), true));
        if (isset($cached[$cacheKey])) {
            return $cached[$cacheKey];
        }
        $cached[$cacheKey] = false;

        if (($idnames !== '*' && !is_array($idnames)) || empty($idnames)) {
            return false;
        }

        // get document record
        if (empty($docid)) {
            $docid = (int)$this->documentIdentifier;
            $docRow = $this->documentObject;
        } else {
            $docRow = $this->getDocument($docid, '*', $published, 0, $checkAccess);

            if (!$docRow) {
                $cached[$cacheKey] = false;
                return false;
            }
            // The id reaches raw SQL below: use the one the database returned, never the caller's value
            $docid = (int)($docRow['id'] ?? 0);
        }
        $table = $this->getDatabase()->getFullTableName('site_tmplvars');
        // get user defined template variables
        if (!empty($fields) && (is_scalar($fields) || \is_array($fields))) {
            if (\is_scalar($fields)) {
                $fields = explode(',', $fields);
            }
            $fields = array_values(array_filter(array_map('trim', $fields), function ($value) {
                return $value !== 'value' && preg_match('/^(\w+|\*)$/D', $value);
            }));
            if (!$fields) {
                $fields = ['*'];
            }
        } else {
            $fields = ['*'];
        }
        $sort = array_filter(array_map('trim', explode(',', (string)$sort)), function ($v) {
            return preg_match('/^\w+(\s+(ASC|DESC))?$/iD', $v);
        });
        $sort = $sort ? $table . '.' . implode(',' . $table . '.', $sort) : '';

        if ($idnames === '*') {
            $query = '' . $table . '.id<>0';
        } else {
            $query = (is_numeric($idnames[0]) ? '' . $table . '.id' : '' . $table . '.name') . " IN ('" . implode("','", $this->getDatabase()->escape($idnames)) . "')";
        }

        $rs = SiteTmplvar::query()
            ->select($fields)
            ->selectRaw(" IF(" . $this->getDatabase()->getConfig('prefix') . "site_tmplvar_contentvalues.value != '', " . $this->getDatabase()->getConfig('prefix') . "site_tmplvar_contentvalues.value, " . $this->getDatabase()->getConfig('prefix') . "site_tmplvars.default_text) as value")
            ->join('site_tmplvar_templates', 'site_tmplvar_templates.tmplvarid', '=', 'site_tmplvars.id')
            ->leftJoin('site_tmplvar_contentvalues', function ($join) use ($docid) {
                $join->on('site_tmplvar_contentvalues.tmplvarid', '=', 'site_tmplvars.id');
                $join->on('site_tmplvar_contentvalues.contentid', '=', \DB::raw($docid));
            })
            ->whereRaw($query . " AND " . $this->getDatabase()->getConfig('prefix') . "site_tmplvar_templates.templateid = '" . (int)$docRow['template'] . "'");
        if ($sort != '') {
            $rs = $rs->orderByRaw($sort);
        }
        $rs = $rs->get();

        $result = $rs->toArray();

        // get default/built-in template variables
        if (is_array($docRow)) {
            ksort($docRow);

            foreach ($docRow as $name => $value) {
                if ($idnames === '*' || \in_array($name, $idnames)) {
                    $result[] = compact('name', 'value');
                }
            }
        }

        $cached[$cacheKey] = $result;

        return $result;
    }

    /**
     * getTemplateVarOutput
     * @param array $idnames {array; '*'}
     * - Which TVs to fetch - Can relate to the TV ids in the db (array elements should be numeric only) or the TV names (array elements should be names only). @required
     * @param string $docid {integer; ''}
     * - Id of a document to get. Default: an empty string which indicates the current document.
     * @param int $published {0; 1; 'all'}
     * - Document publication status. Once the parameter equals 'all', the result will be returned regardless of whether the ducuments are published or they are not. Default: 1.
     * @param string $sep {string}
     * - Separator that is used while concatenating in getTVDisplayFormat(). Default: ''.
     * @return array|bool - Result array, or false.
     * - Result array, or false.
     * @throws InvalidFieldException
     * @throws TableNotDefinedException
     * @throws UnknownFetchTypeException
     * @version 1.0.1 (2014-02-19)
     *
     * @desc Returns an associative array containing TV rendered output values.
     */
    public function getTemplateVarOutput($idnames = [], $docid = '', $published = 1, $sep = '')
    {
        if (is_array($idnames) && empty($idnames)) {
            return false;
        }

        $output = [];
        $vars = ($idnames === '*' || is_array($idnames)) ? $idnames : [$idnames];

        if ((int) $docid > 0) {
            $docid = (int) $docid;
        } else {
            $docid = $this->documentIdentifier;
        }
        // remove sort for speed
        $result = $this->getTemplateVars($vars, '*', $docid, $published, '', '');

        if ($result == false) {
            return false;
        }

        foreach ($result as $iValue) {
            $row = $iValue;

            if (!isset($row['id']) or !$row['id']) {
                $output[$row['name']] = $row['value'];
            } else {
                $output[$row['name']] = getTVDisplayFormat($row['name'], $row['value'], $row['display'], $row['display_params'], $row['type'], $docid, $sep);
            }
        }

        return $output;
    }

    /**
     * Reads the named TVs of many documents in one query, for listings that show a few
     * TVs per item (cards, prices, ratings) where getTemplateVarOutput() per item is N+1.
     *
     * @param array $docIds Document ids, e.g. array_column(getDocumentChildren(...), 'id')
     * @param array $tvNames TV names (or TV ids when every element is numeric)
     * @param bool $withDefaults Fall back to the TV default_text when a value is empty or missing
     * @return array [docid => [tvname => raw value]], [] when no TV matches
     */
    public function getTemplateVarValues(array $docIds, array $tvNames, bool $withDefaults = true): array
    {
        return SiteContent::getTvValues($docIds, $tvNames, $withDefaults);
    }

    /**
     * Returns the full table name based on db settings
     *
     * @param string $tbl Table name
     * @return string Table name with prefix
     * @deprecated use ->getDatabase()->getFullTableName()
     */
    public function getFullTableName($tbl)
    {
        return $this->getDatabase()->getFullTableName($tbl);
    }

    /**
     * Returns the placeholder value
     *
     * @param string $name Placeholder name
     * @return string Placeholder value
     */
    public function getPlaceholder($name)
    {
        return isset($this->placeholders[$name]) ? $this->placeholders[$name] : null;
    }

    /**
     * Sets a value for a placeholder
     *
     * @param string $name The name of the placeholder
     * @param string $value The value of the placeholder
     */
    public function setPlaceholder($name, $value)
    {
        $this->placeholders[$name] = $value;
    }

    /**
     * Set placeholders en masse via an array or object.
     *
     * @param object|array $subject
     * @param string $prefix
     */
    public function toPlaceholders($subject, $prefix = '')
    {
        if (is_object($subject)) {
            $subject = get_object_vars($subject);
        }
        if (is_array($subject)) {
            foreach ($subject as $key => $value) {
                $this->toPlaceholder($key, $value, $prefix);
            }
        }
    }

    /**
     * For use by toPlaceholders(); For setting an array or object element as placeholder.
     *
     * @param string $key
     * @param object|array $value
     * @param string $prefix
     */
    public function toPlaceholder($key, $value, $prefix = '')
    {
        if (is_array($value) || is_object($value)) {
            $this->toPlaceholders($value, "{$prefix}{$key}.");
        } else {
            $this->setPlaceholder("{$prefix}{$key}", $value);
        }
    }

    /**
     * Returns current user id.
     *
     * @param string $context . Default is an empty string which indicates the method should automatically pick 'web (frontend) or 'mgr' (backend)
     * @return bool|int
     */
    public function getLoginUserID($context = '')
    {
        $out = false;
        if (empty($context)) {
            $context = $this->getContext();
        }
        if (isset($_SESSION[$context . 'Validated'])) {
            $out = $_SESSION[$context . 'InternalKey'];
        }

        return $out;
    }

    /**
     * Returns current user name
     *
     * @param string $context . Default is an empty string which indicates the method should automatically pick 'web (frontend) or 'mgr' (backend)
     * @return string
     */
    public function getLoginUserName($context = '')
    {
        $out = false;
        if (empty($context)) {
            $context = $this->getContext();
        }
        if (isset($_SESSION[$context . 'Validated'])) {
            $out = $_SESSION[$context . 'Shortname'];
        }
        return $out;
    }

    /**
     * Returns current login user type - web or manager
     *
     * @return string
     */
    public function getLoginUserType($context = '')
    {
        if (empty($context)) {
            $context = $this->getContext();
        }
        if ($context == 'mgr' && isset($_SESSION['mgrValidated'])) {
            return 'manager';
        } elseif ($context == 'web' && isset($_SESSION['webValidated'])) {
            return 'web';
        }

        return '';
    }

    /**
     * @return string
     */
    public function getContext(): string
    {
        if (empty($this->context)) {
            $out = $this->isFrontend() ? 'web' : 'mgr';
        } else {
            $out = $this->context;
        }

        return $out;
    }

    /**
     * @param $context
     */
    public function setContext($context)
    {
        if (is_scalar($context)) {
            $this->context = $context;
        }
    }

    /**
     * Returns a user info record for the given manager user
     *
     * @param int $uid
     * @return boolean|string
     * @throws InvalidFieldException
     * @throws TableNotDefinedException
     * @throws \AgelxNash\Modx\Evo\Database\Exceptions\Exception
     */
    public function getUserInfo($uid)
    {
        if (isset($this->tmpCache[__FUNCTION__][$uid])) {
            return $this->tmpCache[__FUNCTION__][$uid];
        }

        $row = User::select('users.username', 'users.password', 'user_attributes.*')
            ->join('user_attributes', 'users.id', '=', 'user_attributes.internalKey')
            ->where('users.id', $uid)->first();


        if (is_null($row)) {
            return $this->tmpCache[__FUNCTION__][$uid] = false;
        }

        $row = $row->toArray();

        if (!isset($row['usertype']) || !$row['usertype']) {
            $row['usertype'] = 'manager';
        }

        $this->tmpCache[__FUNCTION__][$uid] = $row;

        return $row;
    }

    /**
     * Returns a record for the web user
     *
     * @param int $uid
     * @return boolean|string
     * @throws InvalidFieldException
     * @throws TableNotDefinedException
     * @throws \AgelxNash\Modx\Evo\Database\Exceptions\Exception
     */
    public function getWebUserInfo($uid)
    {
        return $this->getUserInfo($uid);
    }

    /**
     * Returns an array of document groups that current user is assigned to.
     * This function will first return the web user doc groups when running from
     * frontend otherwise it will return manager user's docgroup.
     *
     * @param boolean $resolveIds Set to true to return the document group names
     *                            Default: false
     * @return string|array
     * @throws InvalidFieldException
     * @throws TableNotDefinedException
     */
    public function getUserDocGroups($resolveIds = false)
    {
        $context = $this->getContext();

        if ($context == 'web' && isset($_SESSION['mgrValidated']) && (isset($_SESSION['mgrRole']) && $_SESSION['mgrRole'] == 1)) {
            $dg = MembergroupAccess::pluck('documentgroup')->toArray();
        } elseif ($context == 'web' && isset($_SESSION['mgrValidated'])) {
            $dg = array_merge(($_SESSION['mgrDocgroups'] ?? []), ($_SESSION['webDocgroups'] ?? []));
        } elseif (isset($_SESSION[$context . 'Docgroups']) && isset($_SESSION[$context . 'Validated'])) {
            $dg = $_SESSION[$context . 'Docgroups'];
            $dgn = isset($_SESSION[$context . 'DocgrpNames']) ? $_SESSION[$context . 'DocgrpNames'] : false;
        } else {
            $dg = '';
        }

        if (!$resolveIds) {
            return $dg;
        }

        if (is_array($dgn)) {
            return $dgn;
        }

        if (is_array($dg)) {
            // resolve ids to names
            $dgn = [];
            $ds = \EvolutionCMS\Models\DocumentgroupName::select('name')
                ->whereIn('id', $dg)
                ->get();

            foreach ($ds as $row) {
                $dgn[] = $row->name;
            }
            // cache docgroup names to session
            $_SESSION[$context . 'DocgrpNames'] = $dgn;

            return $dgn;
        } else {
            return $dg;
        }
    }

    /**
     * Change current web user's password
     *
     * @param string $oldPwd
     * @param string $newPwd
     * @return string|boolean Returns true if successful, oterhwise return error
     *                        message
     * @throws InvalidFieldException
     * @throws TableNotDefinedException
     * @throws \AgelxNash\Modx\Evo\Database\Exceptions\Exception
     * @todo Make password length configurable, allow rules for passwords and translation of messages
     */
    public function changeWebUserPassword($oldPwd, $newPwd)
    {
        if ($_SESSION['webValidated'] != 1) {
            return false;
        }
        $ds = \EvolutionCMS\Models\User::selectRaw('id, username, password')
            ->where('id', (int) $this->getLoginUserID())
            ->first();

        if (is_null($ds)) {
            return false;
        }

        // Read the attributes off the model: `password` is in $hidden, so toArray()
        // would drop it and every comparison below would silently fail.
        $row = [
            'id' => $ds->getKey(),
            'username' => $ds->username,
            'password' => (string) $ds->password,
        ];

        $hashType = $this->getManagerApi()->getHashType($row['password']);

        if ($hashType === 'md5') {
            $matched = hash_equals((string) $row['password'], md5($oldPwd));
        } elseif ($hashType === 'v1') {
            $matched = loginV1($row['id'], $oldPwd, $row['password'], $row['username']);
        } else {
            $matched = $this->getPasswordHash()->CheckPassword($oldPwd, $row['password']);
        }

        if (!$matched) {
            return 'Incorrect password.';
        }
        if (strlen($newPwd) < 6) {
            return 'Password is too short!';
        }

        if ($newPwd == '') {
            return "You didn't specify a password for this user!";
        }

        $hash = $this->getPasswordHash()->HashPassword($newPwd);

        if (!is_string($hash) || $hash === '' || $hash === '*') {
            return 'Password could not be hashed.';
        }

        \EvolutionCMS\Models\User::where('id', (int) $this->getLoginUserID())
            ->update([
                'password' => $hash
            ]);

        // invoke OnWebChangePassword event
        $this->invokeEvent('OnWebChangePassword', [
            'userid' => $row['id'],
            'username' => $row['username'],
            'userpassword' => $newPwd
        ]);
        return true;
    }

    /**
     * Returns true if the current web user is a member the specified groups
     *
     * @param array $groupNames
     * @return boolean
     * @throws InvalidFieldException
     * @throws TableNotDefinedException
     */
    public function isMemberOfWebGroup($groupNames = [])
    {
        if (!is_array($groupNames)) {
            return false;
        }

        $grpNames = isset($_SESSION['mgrUserGroupNames']) ? $_SESSION['mgrUserGroupNames'] : false;
        if (!is_array($grpNames)) {
            $grpNames = MembergroupName::query()
                ->join('member_groups', 'membergroup_names.id', '=', 'member_groups.user_group')
                ->where('member_groups.member', $this->getLoginUserID())
                ->pluck('membergroup_names.name')->toArray();

            // save to cache
            $_SESSION['webUserGroupNames'] = $grpNames;
        }
        foreach ($groupNames as $k => $v) {
            if (in_array(trim($v), $grpNames, true)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Registers Client-side CSS scripts - these scripts are loaded at inside
     * the <head> tag
     *
     * @param string $src
     * @param string $media Default: Empty string
     * @return void
     */
    public function regClientCSS($src, $media = '')
    {
        if (empty($src) || isset($this->loadedjscripts[$src])) {
            return;
        }
        $nextpos = max(array_merge([0], array_keys($this->sjscripts))) + 1;
        $this->loadedjscripts[$src]['startup'] = true;
        $this->loadedjscripts[$src]['version'] = '0';
        $this->loadedjscripts[$src]['pos'] = $nextpos;
        if (stripos($src, '<style') !== false || stripos($src, '<link') !== false) {
            $this->sjscripts[$nextpos] = $src;
        } else {
            $this->sjscripts[$nextpos] = "\t" . '<link rel="stylesheet" type="text/css" href="' . $src . '" ' . ($media ? 'media="' . $media . '" ' : '') . '/>';
        }
    }

    /**
     * Registers Startup Client-side JavaScript - these scripts are loaded at inside the <head> tag
     *
     * @param string $src
     * @param array $options Default: 'name'=>'', 'version'=>'0', 'plaintext'=>false
     */
    public function regClientStartupScript($src, $options = ['name' => '', 'version' => '0', 'plaintext' => false])
    {
        $this->regClientScript($src, $options, true);
    }

    /**
     * Registers Client-side JavaScript these scripts are loaded at the end of the page unless $startup is true
     *
     * @param string $src
     * @param array $options Default: 'name'=>'', 'version'=>'0', 'plaintext'=>false
     * @param boolean $startup Default: false
     * @return void
     */
    public function regClientScript($src, $options = ['name' => '', 'version' => '0', 'plaintext' => false], $startup = false)
    {
        if (empty($src)) {
            return;
        } // nothing to register
        if (!is_array($options)) {
            if (\is_bool($options)) {
                // backward compatibility with old plaintext parameter
                $options = ['plaintext' => $options];
            } elseif (\is_string($options)) {
                // Also allow script name as 2nd param
                $options = ['name' => $options];
            } else {
                $options = [];
            }
        }
        $name = isset($options['name']) ? strtolower($options['name']) : '';
        $version = isset($options['version']) ? $options['version'] : '0';
        $plaintext = isset($options['plaintext']) ? $options['plaintext'] : false;
        $key = !empty($name) ? $name : $src;

        $useThisVer = true;
        if (isset($this->loadedjscripts[$key])) { // a matching script was found
            // if existing script is a startup script, make sure the candidate is also a startup script
            if ($this->loadedjscripts[$key]['startup']) {
                $startup = true;
            }

            if (empty($name)) {
                $useThisVer = false; // if the match was based on identical source code, no need to replace the old one
            } else {
                $useThisVer = version_compare($this->loadedjscripts[$key]['version'], $version, '<');
            }

            if ($useThisVer) {
                if ($startup == true && $this->loadedjscripts[$key]['startup'] == false) {
                    // remove old script from the bottom of the page (new one will be at the top)
                    unset($this->jscripts[$this->loadedjscripts[$key]['pos']]);
                } else {
                    // overwrite the old script (the position may be important for dependent scripts)
                    $overwritepos = $this->loadedjscripts[$key]['pos'];
                }
            } else { // Use the original version
                if ($startup != true || $this->loadedjscripts[$key]['startup'] != false) {
                    return; // the script is already in the right place
                }

                // need to move the exisiting script to the head
                $version = $this->loadedjscripts[$key][$version];
                $src = $this->jscripts[$this->loadedjscripts[$key]['pos']];
                unset($this->jscripts[$this->loadedjscripts[$key]['pos']]);
            }
        }

        if ($useThisVer && $plaintext != true && (stripos($src, "<script") === false)) {
            $src = "\t" . '<script type="text/javascript" src="' . $src . '"></script>';
        }
        if ($startup) {
            $pos = isset($overwritepos) ? $overwritepos : max(array_merge([0], array_keys($this->sjscripts))) + 1;
            $this->sjscripts[$pos] = $src;
        } else {
            $pos = isset($overwritepos) ? $overwritepos : max(array_merge([0], array_keys($this->jscripts))) + 1;
            $this->jscripts[$pos] = $src;
        }
        $this->loadedjscripts[$key]['version'] = $version;
        $this->loadedjscripts[$key]['startup'] = $startup;
        $this->loadedjscripts[$key]['pos'] = $pos;
    }

    /**
     * Returns all registered JavaScripts
     *
     * @return void
     */
    public function regClientStartupHTMLBlock($html)
    {
        $this->regClientScript($html, true, true);
    }

    /**
     * Returns all registered startup scripts
     *
     * @return void
     */
    public function regClientHTMLBlock($html)
    {
        $this->regClientScript($html, true);
    }

    /**
     * Remove unwanted html tags and snippet, settings and tags
     *
     * @param string $html
     * @param string $allowed Default: Empty string
     * @return string
     */
    public function stripTags($html, $allowed = '')
    {
        $t = strip_tags($html, $allowed);
        $t = preg_replace('~\[\*(.*?)\*\]~', '', $t); //tv
        $t = preg_replace('~\[\[(.*?)\]\]~', '', $t); //snippet
        $t = preg_replace('~\[\!(.*?)\!\]~', '', $t); //snippet
        $t = preg_replace('~\[\((.*?)\)\]~', '', $t); //settings
        $t = preg_replace('~\[\+(.*?)\+\]~', '', $t); //placeholders
        $t = preg_replace('~{{(.*?)}}~', '', $t); //chunks
        return $t;
    }

    /**
     * Add an event listener to a plugin - only for use within the current execution cycle
     *
     * @param string $evtName
     * @param string $pluginName
     * @return boolean|int
     */
    public function addEventListener($evtName, $pluginName)
    {
        if (!$evtName || !$pluginName) {
            return false;
        }
        if (!array_key_exists($evtName, $this->pluginEvent)) {
            $this->pluginEvent[$evtName] = [];
        }
        return array_push($this->pluginEvent[$evtName], $pluginName); // return array count
    }

    /**
     * Remove event listener - only for use within the current execution cycle
     *
     * @param string $evtName
     * @return void
     */
    public function removeEventListener($evtName)
    {
        if (!$evtName) {
            return;
        }
        unset($this->pluginEvent[$evtName]);
    }

    /**
     * Remove all event listeners - only for use within the current execution cycle
     */
    public function removeAllEventListener()
    {
        $this->pluginEvent = [];
    }

    protected function restoreEvent()
    {
        $event = $this->event->getPreviousEvent();
        if ($event) {
            $this->event = $event;
            $this->Event = &$this->event;
        } else {
            $this->event->activePlugin = '';
        }

        return $event;
    }

    protected function storeEvent()
    {
        if ($this->event->activePlugin !== '') {
            $event = new Event;
            $event->setPreviousEvent($this->event);
            $this->event = $event;
            $this->Event = &$this->event;
        } else {
            $event = $this->event;
        }

        return $event;
    }

    /**
     * Whether invokeEvent($evtName) would reach anyone: a plugin bound to it or a listener of
     * "evolution.$evtName". Lets a caller skip building costly parameters (old URLs, lists of ids)
     * when nobody listens. A provider declared on demand for the event is registered first, as
     * invokeEvent() does, so its listeners count.
     *
     * @since 3.6.0
     */
    public function hasEventListeners(string $evtName): bool
    {
        if ($evtName === '') {
            return false;
        }
        if (!empty($this->pluginEvent[$evtName])) {
            return true;
        }
        if ($this->onDemandProviders !== null) {
            $this->loadOnDemandProvidersForEvent($evtName);
        }

        return $this['events']->hasListeners('evolution.' . $evtName);
    }

    /**
     * Invoke an event.
     *
     * @param string $evtName
     * @param array $extParams Parameters available to plugins. Each array key will be the PHP variable name, and the array value will be the variable value.
     * @return boolean|array
     */
    public function invokeEvent($evtName, $extParams = [])
    {
        $results = null;

        if (!$evtName) {
            return false;
        }

        if ($this->onDemandProviders !== null) {
            $this->loadOnDemandProvidersForEvent((string) $evtName);
        }

        $out = $this['events']->dispatch('evolution.' . $evtName, [$extParams]);
        if ($out === false) {
            return false;
        }

        if (\is_array($out)) {
            foreach ($out as $result) {
                if ($result !== null) {
                    $results[] = $result;
                }
            }
        }

        if (!isset($this->pluginEvent[$evtName])) {
            return $results ?? false;
        }

        $this->storeEvent();

        foreach ($this->pluginEvent[$evtName] as $pluginName) { // start for loop
            if ($this->dumpPlugins) {
                $eventtime = $this->getMicroTime();
            }
            // reset event object
            $e = &$this->event;
            $e->_resetEventObject();
            $e->name = $evtName;
            $e->activePlugin = $pluginName;

            // get plugin code
            $_ = $this->getPluginCode($pluginName);
            $pluginCode = $_['code'];
            $pluginProperties = $_['props'];

            // load default params/properties
            $parameter = $this->parseProperties($pluginProperties);
            if (!is_array($parameter)) {
                $parameter = [];
            }
            if (!empty($extParams)) {
                $parameter = array_merge($parameter, $extParams);
            }

            // eval plugin
            $this->evalPlugin($pluginCode, $parameter);

            if (class_exists('PHxParser')) {
                $this->setConfig('enable_filter', 0);
            }

            if ($this->dumpPlugins) {
                $eventtime = $this->getMicroTime() - $eventtime;
                $this->pluginsCode .= sprintf(
                    '<fieldset><legend><b>%s / %s</b> (%2.2f ms)</legend>'
                    , $evtName
                    , $pluginName
                    , $eventtime * 1000
                );
                foreach ($parameter as $k => $v) {
                    $this->pluginsCode .= $k . ' => ' . print_r($v, true) . '<br>';
                }
                $this->pluginsCode .= '</fieldset><br />';
                $this->pluginsTime[$evtName . ' / ' . $pluginName] += $eventtime;
            }
            if ($this->event->getOutput() != '') {
                $results[] = $this->event->getOutput();
            }
            if ($this->event->_propagate != true) {
                break;
            }
        }

        $this->restoreEvent();
        return $results;
    }

    /**
     * Returns plugin-code and properties
     *
     * @param string $pluginName
     * @return array Associative array consisting of 'code' and 'props'
     * @throws InvalidFieldException
     * @throws TableNotDefinedException
     * @throws \AgelxNash\Modx\Evo\Database\Exceptions\Exception
     */
    public function getPluginCode($pluginName)
    {
        $plugin = [];
        if (isset($this->pluginCache[$pluginName])) {
            $pluginCode = $this->pluginCache[$pluginName];
            if (isset($this->pluginCache[$pluginName . 'Props'])) {
                $pluginProperties = $this->pluginCache[$pluginName . 'Props'];
            } else {
                $pluginProperties = '';
            }
        } else {

            $plugin = SitePlugin::select('name', 'plugincode', 'properties')
                ->where('name', $pluginName)->where('disabled', 0)->first();

            if (!is_null($plugin)) {
                $pluginCode = $this->pluginCache[$plugin->name] = $plugin->plugincode;
                $pluginProperties = $this->pluginCache[$plugin->name . 'Props'] = $plugin->properties;
            } else {
                $pluginCode = $this->pluginCache[$pluginName] = "return false;";
                $pluginProperties = '';
            }
        }
        $plugin['code'] = $pluginCode;
        $plugin['props'] = $pluginProperties;

        return $plugin;
    }

    /**
     * Parses a resource property string and returns the result as an array
     *
     * @param string|array $propertyString
     * @param string|null $elementName
     * @param string|null $elementType
     * @return array Associative array in the form property name => property value
     */
    public function parseProperties($propertyString, $elementName = null, $elementType = null)
    {
        $property = [];

        if (\is_scalar($propertyString)) {
            $propertyString = trim($propertyString);
            $propertyString = str_replace(
                ['{}', '} {']
                , ['', ',']
                , $propertyString
            );
            if (!empty($propertyString) && $propertyString !== '{}') {
                $jsonFormat = data_is_json($propertyString, true);
                // old format
                if ($jsonFormat === false) {
                    $props = explode('&', $propertyString);
                    foreach ($props as $prop) {

                        if (empty($prop)) {
                            continue;
                        }

                        if (strpos($prop, '=') === false) {
                            $property[trim($prop)] = '';
                            continue;
                        }

                        $_ = explode('=', $prop, 2);
                        $key = trim($_[0]);
                        $p = explode(';', trim($_[1]));
                        switch ($p[1]) {
                            case 'list':
                            case 'list-multi':
                            case 'checkbox':
                            case 'radio':
                                $value = !isset($p[3]) ? '' : $p[3];
                                break;
                            default:
                                $value = !isset($p[2]) ? '' : $p[2];
                        }
                        if (!empty($key)) {
                            $property[$key] = $value;
                        }
                    }
                    // new json-format
                } else if (!empty($jsonFormat)) {
                    foreach ($jsonFormat as $key => $row) {
                        if (!empty($key)) {
                            if (is_array($row)) {
                                if (isset($row[0]['value'])) {
                                    $value = $row[0]['value'];
                                }
                            } else {
                                $value = $row;
                            }
                            if (isset($value) && $value !== '') {
                                $property[$key] = $value;
                            }
                        }
                    }
                }
            }
        } elseif (\is_array($propertyString)) {
            $property = $propertyString;
        }
        if (!empty($elementName) && !empty($elementType)) {
            $out = $this->invokeEvent('OnParseProperties', [
                'element' => $elementName,
                'type' => $elementType,
                'args' => $property
            ]);
            if (is_array($out)) {
                $out = array_pop($out);
            }
            if (is_array($out)) {
                $property = $out;
            }
        }

        return $property;
    }

    /**
     * @deprecated
     */
    public function parseDocBlockFromFile($element_dir, $filename, $escapeValues = false)
    {
        $data = $this->get('DocBlock')->parseFromFile($element_dir, $filename);
        return $data;
    }

    /**
     * @deprecated
     */
    public function parseDocBlockFromString($string, $escapeValues = false)
    {
        $data = $this->get('DocBlock')->parseFromString($string);
        return $data;
    }

    /**
     * @deprecated
     */
    public function parseDocBlockLine($line, $docblock_start_found, $name_found, $description_found, $docblock_end_found)
    {
        return $this->get('DocBlock')->parseLine($line, $docblock_start_found, $name_found, $description_found, $docblock_end_found);
    }

    /**
     * @deprecated
     */
    public function convertDocBlockIntoList($parsed)
    {
        return $this->get('DocBlock')->convertIntoList($parsed);
    }

    /**
     * @param string $string
     * @return string
     * @deprecated
     */
    public function removeSanitizeSeed($string = '')
    {
        return removeSanitizeSeed($string);
    }

    /**
     * @param string $content
     * @return string
     */
    public function cleanUpMODXTags($content = '')
    {
        if ($this->minParserPasses < 1) {
            return $content;
        }

        $enable_filter = $this->getConfig('enable_filter');
        $this->setConfig('enable_filter', 1);
        $_ = ['[* *]', '[( )]', '{{ }}', '[[ ]]', '[+ +]'];
        foreach ($_ as $brackets) {
            [$left, $right] = explode(' ', $brackets);
            if (strpos($content, $left) !== false) {
                if ($left === '[*') {
                    $content = $this->mergeDocumentContent($content);
                } elseif ($left === '[(') {
                    $content = $this->mergeSettingsContent($content);
                } elseif ($left === '{{') {
                    $content = $this->mergeChunkContent($content);
                } elseif ($left === '[[') {
                    $content = $this->evalSnippets($content);
                }
            }
        }
        foreach ($_ as $brackets) {
            [$left, $right] = explode(' ', $brackets);
            if (strpos($content, $left) !== false) {
                $matches = $this->getTagsFromContent($content, $left, $right);
                $content = isset($matches[0]) ? str_replace($matches[0], '', $content) : $content;
            }
        }
        $this->setConfig('enable_filter', $enable_filter);
        return $content;
    }

    /**
     * @param string $str
     * @param string $allowable_tags
     * @return string
     */
    public function strip_tags($str = '', $allowable_tags = '')
    {
        $str = strip_tags($str, $allowable_tags);
        modx_sanitize_gpc($str);
        return $str;
    }

    /**
     * {@inheritdoc}
     */
    public function addSnippet($name, $phpCode, $namespace = '#', array $defaultParams = [])
    {
        $this->snippetCache[$namespace . $name] = $phpCode;
        $this->snippetCache[$namespace . $name . 'Props'] = $defaultParams;
        $this->noteElementFromCode('snippet', $namespace . $name);
    }

    /**
     * {@inheritdoc}
     */
    public function addChunk($name, $text, $namespace = '#')
    {
        $this->chunkCache[$namespace . $name] = $text;
        $this->noteElementFromCode('chunk', $namespace . $name);
    }

    /**
     * The caches above also hold the elements of the database, so they cannot tell which came from code.
     */
    private function noteElementFromCode(string $type, string $name): void
    {
        if (!$this->isBackend()) {
            return;
        }

        $this->elementsFromCode[$type][$name] = '';
        foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 8) as $frame) {
            $file = $frame['file'] ?? '';
            if ($file === '' || $file === __FILE__ || $file === __DIR__ . DIRECTORY_SEPARATOR . 'ServiceProvider.php'
                || str_contains(strtr($file, '\\', '/'), '/vendor/illuminate/')
            ) {
                continue;
            }
            $this->elementsFromCode[$type][$name] = $file;
            break;
        }
    }

    /**
     * {@inheritdoc}
     */
    public function findElements($type, $scanPath, array $ext)
    {
        $out = [];

        if (!is_dir($scanPath) || empty($ext)) {
            return $out;
        }
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($scanPath, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($iterator as $item) {
            /**
             * @var \SplFileInfo $item
             */
            if ($item->isFile() && $item->isReadable() && \in_array($item->getExtension(), $ext)) {
                $name = $item->getBasename('.' . $item->getExtension());
                $path = ltrim(str_replace(
                    [rtrim($scanPath, '//'), '/'],
                    ['', '\\'],
                    $item->getPath() . '/'
                ), '\\');

                if (!empty($path)) {
                    $name = $path . $name;
                }
                switch ($type) {
                    case 'chunk':
                        $out[$name] = file_get_contents($item->getRealPath());
                        break;
                    case 'snippet':
                        $out[$name] = "return require '" . $item->getRealPath() . "';";
                        break;
                    default:
                        throw new \Exception;
                }
            }
        }

        return $out;
    }

    /**
     * @param string $phpcode
     * @param string $evalmode
     * @param string $safe_functions
     * @return string|void
     */
    public function safeEval($phpcode = '', $evalmode = '', $safe_functions = '')
    {
        if ($evalmode == '') {
            $evalmode = $this->getConfig('allow_eval');
        }
        if ($safe_functions == '') {
            $safe_functions = $this->getConfig('safe_functions_at_eval');
        }

        modx_sanitize_gpc($phpcode);

        switch ($evalmode) {
            case 'with_scan':
                $isSafe = $this->isSafeCode($phpcode, $safe_functions);
                break;
            case 'with_scan_at_post':
                $isSafe = $_POST ? $this->isSafeCode($phpcode, $safe_functions) : true;
                break;
            case 'everytime_eval':
                $isSafe = true;
                break; // Should debug only
            case 'dont_eval':
            default:
                return $phpcode;
        }

        if (!$isSafe) {
            $msg = $phpcode . "\n" . $this->currentSnippet . "\n" . print_r($_SERVER, true);
            $title = 'Unknown eval was executed (' . ($this->getPhpCompat()->htmlspecialchars(substr(trim($phpcode), 0, 50))) . ')';

            $this->getService('ExceptionHandler')
                ->messageQuit($title, '', true, '', '', 'Parser', $msg);
            return;
        }

        ob_start();
        $return = eval ($phpcode);
        $echo = ob_get_clean();

        if (is_array($return)) {
            return 'array()';
        }

        $output = $echo . $return;
        modx_sanitize_gpc($output);
        return $this->getPhpCompat()->htmlspecialchars($output); // Maybe, all html tags are dangerous
    }

    /**
     * @param string $phpcode
     * @param string $safe_functions
     * @return bool
     */
    public function isSafeCode($phpcode = '', $safe_functions = '')
    { // return true or false
        if ($safe_functions == '') {
            return false;
        }

        $safe = explode(',', $safe_functions);

        $phpcode = rtrim($phpcode, ';') . ';';
        $tokens = token_get_all('<?php ' . $phpcode);
        foreach ($tokens as $i => $token) {
            if (!is_array($token)) {
                continue;
            }
            $tokens[$i]['token_name'] = token_name($token[0]);
        }
        foreach ($tokens as $token) {
            if (!is_array($token)) {
                continue;
            }
            switch ($token['token_name']) {
                case 'T_STRING':
                    if (!in_array($token[1], $safe)) {
                        return false;
                    }
                    break;
                case 'T_VARIABLE':
                    if ($token[1] === '$GLOBALS') {
                        return false;
                    }
                    break;
                case 'T_EVAL':
                    return false;
            }
        }
        return true;
    }

    /**
     * @param string $str
     * @return bool|mixed|string
     */
    /**
     * Resolve one @FILE candidate to a real path inside the installation, or false.
     *
     * The old check compared the unresolved concatenation against EVO_MANAGER_PATH, so a `..`
     * segment walked straight past it - and past EVO_BASE_PATH - to anywhere the web user could
     * read. Containment is decided on the resolved path instead.
     *
     * @param string $candidate
     * @return string|false
     * @since 3.5.8
     */
    public function resolveAtBindFilePath($candidate)
    {
        $resolved = realpath($candidate);
        if ($resolved === false || !is_file($resolved)) {
            return false;
        }

        $base = realpath(EVO_BASE_PATH);
        if ($base === false) {
            return false;
        }

        $resolved = str_replace(DIRECTORY_SEPARATOR, '/', $resolved);
        $base = rtrim(str_replace(DIRECTORY_SEPARATOR, '/', $base), '/') . '/';

        if (strpos($resolved, $base) !== 0) {
            return false;
        }

        // the manager and the core hold source, configuration and .env, none of it content
        foreach ([EVO_MANAGER_PATH, EVO_CORE_PATH] as $protected) {
            $protected = realpath($protected);
            if ($protected !== false) {
                $protected = rtrim(str_replace(DIRECTORY_SEPARATOR, '/', $protected), '/') . '/';
                // a core that is not below the base (a relocated one) is not what the base serves
                if ($protected !== $base && strpos($protected, $base) === 0 && strpos($resolved, $protected) === 0) {
                    return false;
                }
            }
        }

        return $resolved;
    }

    /**
     * The file an @FILE or @INCLUDE binding names, or false.
     *
     * One containment rule for every binding. It used to be four, and only one
     * of them resolved the path before checking it.
     *
     * @param string $relative the binding's argument, as typed
     * @param string[] $searchPaths prefixes below EVO_BASE_PATH, in order
     * @return string|false
     * @since 3.5.8
     */
    public function atBindFilePath($relative, array $searchPaths = [''])
    {
        $relative = trim((string) $relative);
        $relative = ltrim(str_replace(chr(92), '/', $relative), '/');

        if ($relative === '') {
            return false;
        }

        foreach ($searchPaths as $path) {
            $resolved = $this->resolveAtBindFilePath(EVO_BASE_PATH . $path . $relative);

            if ($resolved !== false) {
                return $resolved;
            }
        }

        return false;
    }

    /**
     * Whether a file resolved by atBindFilePath() may be handed out as text by @FILE or the
     * file_get_contents modifier: no source (PHP-like files, wherever they live: snippets,
     * plugins, modules), no hidden files or folders, no generated or backup data.
     *
     * @param string|false $path
     * @return bool
     */
    public function atBindFileIsReadable($path)
    {
        if ($path === false || $path === '') {
            return false;
        }
        $path = str_replace(DIRECTORY_SEPARATOR, '/', (string) $path);
        $base = realpath(EVO_BASE_PATH);
        $relative = $base === false ? $path : ltrim(substr($path, strlen(rtrim(str_replace(DIRECTORY_SEPARATOR, '/', $base), '/'))), '/');

        foreach (explode('/', $relative) as $segment) {
            if (strpos($segment, '.') === 0) {
                return false;
            }
        }
        if (preg_match('~^assets/(?:cache|backup)(?:/|$)~i', $relative)) {
            return false;
        }
        $ext = '.' . strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $denied = array_merge(self::AT_BIND_FILE_DENIED_EXTENSIONS, ['.pht', '.cgi', '.pl', '.py', '.sh', '.env', '.ini', '.sql', '.log', '.bak', '.conf', '.pem', '.key']);

        return !in_array($ext, $denied, true);
    }

    public function atBindFileContent($str = '')
    {

        if (stripos($str, '@FILE') !== 0) {
            return $str;
        }
        if (strpos($str, "\n") !== false) {
            $str = substr($str, 0, strpos("\n", $str));
        }

        if (in_array($this->getExtFromFilename($str), self::AT_BIND_FILE_DENIED_EXTENSIONS, true)) {
            return 'Could not retrieve PHP file.';
        }

        $str = substr($str, 6);
        $str = trim($str);
        if (strpos($str, '\\') !== false) {
            $str = str_replace('\\', '/', $str);
        }
        $str = ltrim($str, '/');

        $errorMsg = "Could not retrieve string '" . $str . "'.";

        $file_path = $this->atBindFilePath($str, [
            'assets/tvs/',
            'assets/chunks/',
            'assets/templates/',
            $this->getConfig('rb_base_url') . 'files/',
            ''
        ]);

        if ($file_path === false || !$this->atBindFileIsReadable($file_path)) {
            return $errorMsg;
        }

        $content = (string) file_get_contents($file_path);
        if ($content === false) {
            return $errorMsg;
        }

        return $content;
    }

    /**
     * @param $str
     * @return bool|string
     */
    public function getExtFromFilename($str)
    {
        $str = strtolower(trim($str));
        $pos = strrpos($str, '.');
        if ($pos === false) {
            return false;
        }

        return substr($str, $pos);
    }

    /**
     * Whether server_offset_time is automatic (stored empty), read once the settings are loaded.
     *
     * @var bool|null
     */
    protected $automaticServerOffset = null;

    /**
     * Whether server_offset_time is automatic: the legacy layer then works in the site timezone.
     *
     * @since 3.6.1
     */
    public function usesAutomaticServerOffset(): bool
    {
        return $this->automaticServerOffset
            ?? Support\ServerOffset::isAutomatic($this->config[Support\ServerOffset::SETTING] ?? null);
    }

    /**
     * The timezone legacy timestamps (time() + server_offset_time) are shown and read in:
     * the site timezone when the offset is automatic, UTC when it is a number.
     *
     * @since 3.6.1
     */
    public function timestampTimezone(): string
    {
        return Support\ServerOffset::timezone($this->usesAutomaticServerOffset(), $this->getConfig('site_timezone'));
    }

    /**
     * Format a legacy timestamp (time() + server_offset_time) with a date() format.
     *
     * @since 3.6.1
     */
    public function formatTimestamp(int $timestamp, string $format): string
    {
        return Carbon::createFromTimestamp($timestamp, $this->timestampTimezone())->format($format);
    }

    /**
     * Read the mode of server_offset_time and leave the offset in seconds in the configuration,
     * so that code reading $config['server_offset_time'] always does arithmetic with a number.
     */
    protected function resolveServerOffset(bool $readMode): void
    {
        $name = Support\ServerOffset::SETTING;
        $stored = $this['config']->has('cms.settings.' . $name)
            ? $this['config']->get('cms.settings.' . $name)
            : ($this->config[$name] ?? null);
        if ($readMode) {
            $this->automaticServerOffset = Support\ServerOffset::isAutomatic($stored);
        }
        $this->setConfig($name, $this->automaticServerOffset ? 0 : Support\ServerOffset::seconds($stored));
    }

    /**
     * Get Evolution CMS settings including, but not limited to, the system_settings table
     */
    public function getSettings()
    {
        $serverTimezone = date_default_timezone_get();

        /**
         * Restore original settings
         * And hack again at the getSettings() method
         * @TODO: This is dirty code. Any ideas?
         */
        $this->config = $this->saveConfig;
        $this->saveConfig = [];

        if (empty($this->config)) {
            $this->recoverySiteCache();
        }

        /**
         * @TODO: This is dirty code. Any ideas?
         */
        $this->config = $this->configCompatibility();

        $this->loadConfig();
        $this->dropManagerLanguagePath();

        // Apply the system timezone before user settings and OnLoadSettings hooks.
        $siteTimezone = Support\SiteTimezone::apply(
            $this->getConfig('site_timezone'),
            $serverTimezone
        );
        $this->setConfig('site_timezone', $siteTimezone);
        $this['config']->set('app.timezone', $siteTimezone);
        $this->resolveServerOffset(true);

        // now merge user settings into evo-configuration
        $this->getUserSettings();
        $this->setConfig('site_timezone', $siteTimezone);
        $this->resolveServerOffset(false);
        $this->invokeEvent('OnLoadSettings', ['config' => &$this->config]);
        $this->resolveServerOffset(false);

        // The backend builds ManagerTheme before reading factory defaults. Realign it
        // after per-user settings and OnLoadSettings have changed the configuration.
        $this->syncManagerTheme();
    }

    /**
     * manager_language names a file to include, here and in packages that read it as it
     * stands, and a stored value may be anything: only a locale name gets into the
     * configuration. A deleted locale passes, it reads as English where it is used.
     */
    private function dropManagerLanguagePath(): void
    {
        $language = $this->config['manager_language'] ?? '';
        if ($language !== '' && !Support\ManagerLanguage::isName($language)) {
            $this->config['manager_language'] = Support\ManagerLanguage::DEFAULT;
        }
    }

    /**
     * Realign the already resolved ManagerTheme with the current manager_theme and
     * manager_language. A different theme needs a new instance (the theme name drives the
     * view namespaces, the style and the theme snippets/chunks); a different language only
     * needs the lexicon read again.
     */
    protected function syncManagerTheme(): void
    {
        if (!$this->isBackend() || !$this->resolved('ManagerTheme')) {
            return;
        }

        $managerTheme = $this['ManagerTheme'];
        if (!$managerTheme instanceof ManagerTheme) {
            return;
        }

        $theme = (string) $this->getConfig('manager_theme', 'default');
        if ($theme !== '' && $theme !== $managerTheme->getTheme()) {
            // Dropped, not rebuilt: the next call resolves it again from the merged config.
            $this->forgetInstance('ManagerTheme');
            Facade::clearResolvedInstance('ManagerTheme');

            return;
        }

        $language = (string) $this->getConfig('manager_language');
        if ($language !== '' && $language !== $managerTheme->getLangName()) {
            $managerTheme->reloadLang($language);
        }
    }

    /**
     * Load the current user's settings and merge them into the CMS configuration.
     *
     * On the frontend, manager settings are also loaded when a manager is logged in;
     * web-user settings take precedence for keys shared by both users. Each user's
     * settings are stored in the corresponding session entry. When both IDs name
     * the same user, the raw row is reused only within this call; later calls still
     * query the database. Before overriding
     * configuration values, their previous values are saved in configGlobal.
     * Returns an empty array when neither user is logged in or no settings exist.
     *
     * @return array<string, mixed> The effective user settings keyed by setting name.
     * @since 3.5.9 Updated settings loading without changing the merge behavior.
     */
    public function getUserSettings()
    {
        $id = $this->getLoginUserID();
        $mgrid = $this->isFrontend() ? $this->getLoginUserID('mgr') : false;
        if (!$id && !$mgrid) {
            return [];
        }

        $usrSettings = [];
        $loadedSettings = null;
        if ($id) {
            $usrType = $this->getLoginUserType();
            if (isset($usrType) && $usrType === 'manager') {
                $usrType = 'mgr';
            }

            if ($usrType === 'mgr' && $this->isBackend()) {
                // invoke the OnBeforeManagerPageInit event, only if in backend
                $this->invokeEvent("OnBeforeManagerPageInit");
            }

            $usrSettings = Models\UserSetting::where('user', '=', $id)->pluck('setting_value', 'setting_name')->toArray();
            $loadedSettings = $usrSettings;

            if (get_by_key($usrSettings, 'which_browser') === 'default') {
                $usrSettings['which_browser'] = get_by_key(
                    $this->configGlobal,
                    'which_browser',
                    $this->getConfig('which_browser')
                );
            }

            if (isset($usrType)) {
                $_SESSION[$usrType . 'UsrConfigSet'] = $usrSettings;
            } // store user settings in session
        }
        if ($mgrid) {
            $musrSettings = $loadedSettings !== null && $id === $mgrid
                ? $loadedSettings
                : Models\UserSetting::where('user', '=', $mgrid)->pluck('setting_value', 'setting_name')->toArray();

            $_SESSION['mgrUsrConfigSet'] = $musrSettings; // store user settings in session
            if (!empty($musrSettings)) {
                $usrSettings = array_merge($musrSettings, $usrSettings);
            }
        }

        // The same rule as dropManagerLanguagePath(); the system language stays.
        if (isset($usrSettings['manager_language']) && !Support\ManagerLanguage::isName($usrSettings['manager_language'])) {
            unset($usrSettings['manager_language']);
        }

        if (empty($usrSettings)) {
            return [];
        }

        // save global values before overwriting/merging array
        foreach ($usrSettings as $param => $value) {
            $currentValue = $this->getConfig($param);
            if ($currentValue !== null) {
                $this->configGlobal[$param] = $currentValue;
            }
        }

        $this->config = array_merge($this->config, $usrSettings);
        $this->setConfig(
            'filemanager_path',
            str_replace('[(base_path)]', EVO_BASE_PATH, $this->getConfig('filemanager_path'))
        );
        $this->setConfig(
            'rb_base_dir',
            str_replace('[(base_path)]', EVO_BASE_PATH, $this->getConfig('rb_base_dir'))
        );

        // A per-user filemanager_path may narrow the file manager root to a subfolder of the
        // site-wide one, but never widen it past that root: the per-user value is attacker-reachable
        // (it is an ordinary user setting), while the file manager keys its group ACL on the
        // site-wide root (configGlobal). Drop an override that escapes the system root.
        if (isset($this->configGlobal['filemanager_path'])) {
            $systemPath = str_replace('[(base_path)]', EVO_BASE_PATH, (string) $this->configGlobal['filemanager_path']);
            $allowed = Support\FileManagerAccess::userRootAllowed(
                realpath($systemPath),
                realpath((string) $this->getConfig('filemanager_path'))
            );
            if (!$allowed) {
                $this->setConfig('filemanager_path', $systemPath);
            }
        }

        return $usrSettings;
    }

    /**
     * The settings are only readable when the CMS is installed: during install
     * the tables do not exist yet, and on a bare checkout the connection config
     * (config/database/connections/) has not been written at all.
     */
    private function canReadSettingsFromDatabase(): bool
    {
        if (IN_INSTALL_MODE !== false) {
            return false;
        }

        $config = $this['config'];

        return $config->get('database.connections.' . $config->get('database.default', 'default')) !== null;
    }

    private function recoverySiteCache()
    {
        $siteCacheDir = $this->bootstrapPath();
        $siteCachePath = $this->getSiteCacheFilePath();

        if (is_file($siteCachePath)) {
            include $siteCachePath;
        }

        if (!empty($this->config)) {
            return;
        }

        $useDatabase = $this->canReadSettingsFromDatabase();

        $cache = new Legacy\Cache();
        $cache->setCachepath($siteCacheDir);
        $cache->setReport(false);

        if ($useDatabase)
            $cache->buildCache($this);

        clearstatcache();
        if (is_file($siteCachePath)) {
            include $siteCachePath;
        }
        if (!empty($this->config)) {
            return;
        }
        if ($useDatabase)
            $this->config = Models\SystemSetting::all()
                ->pluck('setting_value', 'setting_name')
                ->toArray();

        if ($this->getConfig('enable_filter') === null) {
            return;
        }
        if ($useDatabase)
            if (Models\SitePlugin::activePhx()->count() === 0) {
                $this->setConfig('enable_filter', '0');
            }
    }


    /***************************************************************************************/
    /* End of API functions                                       */
    /***************************************************************************************/

    /**
     * PHP error handler set by http://www.php.net/manual/en/function.set-error-handler.php
     *
     * Checks the PHP error and calls messageQuit() unless:
     *  - error_reporting() returns 0, or
     *  - the PHP error level is 0, or
     *  - the PHP error level is 8 (E_NOTICE) and stopOnNotice is false
     *
     * @param int $nr The PHP error level as per http://www.php.net/manual/en/errorfunc.constants.php
     * @param string $text Error message
     * @param string $file File where the error was detected
     * @param string $line Line number within $file
     * @return boolean
     * @since 1.4
     * @todo [remove@3.7] Remove in Evolution CMS 3.7
     */
    public function phpError($nr, $text, $file, $line)
    {
        /* @phpstan-ignore-next-line return.missing deprecated */
        $this->getService('ExceptionHandler')->phpError($nr, $text, $file, $line);
    }

    /**
     * @param string $msg
     * @param string $query
     * @param bool $is_error
     * @param string $nr
     * @param string $file
     * @param string $source
     * @param string $text
     * @param string $line
     * @param string $output
     * @return bool
     * @deprecated
     */
    public function messageQuit($msg = 'unspecified error', $query = '', $is_error = true, $nr = '', $file = '', $source = '', $text = '', $line = '', $output = '')
    {
        return $this->getService('ExceptionHandler')->messageQuit($msg, $query, $is_error, $nr, $file, $source, $text, $line, $output);
    }

    /**
     * @param $backtrace
     * @return string
     * @deprecated since EVO 3.2.7
     * @TODO: will be delete EVO 3.5
     */
    public function get_backtrace($backtrace)
    {
        return $this->getService('ExceptionHandler')->getBacktrace($backtrace);
    }

    /**
     * @return string
     */
    public function getRegisteredClientScripts()
    {
        return implode("\n", $this->jscripts);
    }

    /**
     * @return string
     */
    public function getRegisteredClientStartupScripts()
    {
        return implode("\n", $this->sjscripts);
    }

    /**
     * Format alias to be URL-safe. Strip invalid characters.
     *
     * @param string $alias Alias to be formatted
     * @return string Safe alias
     */
    public function stripAlias($alias)
    {
        // let add-ons overwrite the default behavior
        $results = $this->invokeEvent('OnStripAlias', [
            'alias' => $alias,
            'manager_language' => $this->getConfig('manager_language'),
        ]);
        if (!empty($results)) {
            // if multiple plugins are registered, only the last one is used
            return end($results);
        }

        // default behavior: strip invalid characters and replace spaces with dashes.
        $alias = strip_tags($alias); // strip HTML
        $alias = preg_replace('/[^\.A-Za-z0-9 _-]/', '', $alias); // strip non-alphanumeric characters
        $alias = preg_replace('/\s+/', '-', $alias); // convert white-space to dash
        $alias = preg_replace('/-+/', '-', $alias);  // convert multiple dashes to one
        $alias = trim($alias, '-'); // trim excess
        return $alias;
    }

    /**
     * @deprecated since EVO 3.2.7, use UrlProcessor::getHiddenIdFromAlias()
     * @TODO: will be delete EVO 3.5
     */
    public function getHiddenIdFromAlias($parentid, $alias)
    {
        return UrlProcessor::getHiddenIdFromAlias($parentid, $alias);
    }

    /**
     * @deprecated since EVO 3.2.7, use UrlProcessor::getIdFromAlias()
     * @TODO: will be delete EVO 3.5
     */
    public function getIdFromAlias($alias)
    {
        return UrlProcessor::getIdFromAlias($alias);
    }

    /**
     * @param string $str
     * @return bool|mixed|string
     */
    public function atBindInclude($str = '')
    {
        if (strpos($str, '@INCLUDE') !== 0) {
            return $str;
        }
        if (strpos($str, "\n") !== false) {
            $str = substr($str, 0, strpos("\n", $str));
        }

        $str = substr($str, 9);

        // This includes rather than reads, so the path settles on is the
        // path PHP executes. The old check ran on the string as typed, which
        // a `..` walked straight past.
        $file_path = $this->atBindFilePath($str, ['', 'assets/templates/']);

        if ($file_path === false) {
            return false;
        }

        ob_start();
        $modx = &$this;
        $result = include($file_path);
        if ($result === 1) {
            $result = '';
        }
        $content = ob_get_clean();
        if (!$content && $result) {
            $content = $result;
        }
        return $content;
    }

    // php compat

    /**
     * @param $str
     * @param int $flags
     * @param string $encode
     * @return mixed
     */
    public function htmlspecialchars($str, $flags = ENT_COMPAT, $encode = '')
    {
        return $this->getPhpCompat()->htmlspecialchars($str, $flags, $encode);
    }

    /**
     * @param $string
     * @param bool $returnData
     * @return bool|mixed
     * @deprecated
     */
    public function isJson($string, $returnData = false)
    {
        return data_is_json($string, $returnData);
    }

    /**
     * @param $key
     * @return array
     */
    public function splitKeyAndFilter($key)
    {
        if ($this->getConfig('enable_filter') && strpos($key, ':') !== false && stripos($key, '@FILE') !== 0) {
            [$key, $modifiers] = explode(':', $key, 2);
        } else {
            $modifiers = false;
        }

        $key = trim($key);
        if ($modifiers !== false) {
            $modifiers = trim($modifiers);
        }

        return [$key, $modifiers];
    }

    /**
     * @param string $value
     * @param bool $modifiers
     * @param string $key
     * @return string
     */
    public function applyFilter($value = '', $modifiers = false, $key = '')
    {
        if ($modifiers === false || $modifiers === 'raw') {
            return $value;
        }
        if ($modifiers !== false) {
            $modifiers = trim($modifiers);
        }

        return $this->getModifiers()->phxFilter($key, $value, $modifiers);
    }

    // End of class.

    /**
     * @param string $title
     * @param string $msg
     * @param int $type
     * @throws Exception
     * @throws InvalidFieldException
     * @throws TableNotDefinedException
     * @throws \AgelxNash\Modx\Evo\Database\Exceptions\Exception
     * @throws \AgelxNash\Modx\Evo\Database\Exceptions\GetDataException
     * @throws \AgelxNash\Modx\Evo\Database\Exceptions\TooManyLoopsException
     */
    public function addLog($title = 'no title', $msg = '', $type = 1)
    {
        if ($title === '') {
            $title = 'no title';
        }
        if (is_array($msg)) {
            $msg = '<pre>' . print_r($msg, true) . '</pre>';
        } elseif ($msg === '') {
            $msg = $_SERVER['REQUEST_URI'];
        }
        $this->logEvent(0, $type, $msg, $title);
    }

    /**
     * @param array $data
     * @return $this
     */
    public function addDataToView($data = [])
    {
        if (!is_array($data)) {
            return $this;
        }

        $this->dataForView = array_merge($this->dataForView, $data);
        $this->shareDataForView($data);

        return $this;
    }

    public function getDataForView()
    {
        return $this->dataForView;
    }

    protected function shareDataForView(array $data): void
    {
        if ($data === [] || !$this->bound('view')) {
            return;
        }

        $this['view']->share($data);
    }

    /**
     * @param string $name
     * @param string $file
     * @param string $icon
     * @param array $params
     */
    public function registerModule($name, $file, $icon = 'evo-icon evo-icon-cube', $params = [])
    {
        if (!$this->isBackend() || is_cli()) {
            return false;
        }

        $module_id = md5($name);

        $this->modulesFromFile[$module_id] = [
            'id' => $module_id,
            'name' => $name,
            'file' => $file,
            'icon' => $icon,
            'properties' => $params,
        ];

        return $module_id;
    }

    /**
     * @param string $name
     * @param string $file
     * @param string $icon
     * @param string $hidden
     */
    public function registerRoutingModule($name, $file, $icon = 'evo-icon evo-icon-cube', $hidden = false)
    {
        $params = [
            'routes' => $file,
            'hidden' => $hidden,
        ];

        if ($module_id = $this->registerModule($name, $file, $icon, $params)) {
            // the module ACL of execute_module.processor.php, which these routes never pass through
            Route::middleware(['mgr', Middleware\RoutingModuleAccess::class . ':' . $module_id])
                ->prefix('modules/' . $module_id)
                ->group($file);

            return $module_id;
        }

        return false;
    }

    final public function __clone()
    {}

    public function maintenanceMode(): \Illuminate\Contracts\Foundation\MaintenanceMode
    {
        return new MaintenanceMode();
    }

    public function hasDebugModeEnabled()
    {
        return false;
    }

    /**
     * Get the application's fallback locale.
     *
     * The translator takes it when it is built (Illuminate\Translation\TranslationServiceProvider):
     * a line missing in the current locale - a package that ships only some locales - is then read
     * from this one instead of showing its key.
     *
     * @return string
     */
    public function getFallbackLocale()
    {
        return $this['config']->get('app.fallback_locale');
    }
}
