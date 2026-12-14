<?php namespace EvolutionCMS\Middleware;

use Closure;
use EvolutionCMS\Support\CsrfMessage;
use Illuminate\Support\Facades\Response;

/**
 * Rejects Manager requests that do not carry a valid CSRF token.
 *
 * The check fails closed: a request that is subject to verification is rejected when the
 * token is absent, when the session holds no token, or when the two do not match. Earlier
 * releases only compared the token when the request happened to supply one, which meant a
 * cross-site request that simply omitted `_token` was never checked at all.
 *
 * @since 3.5.8
 */
class VerifyCsrfToken
{
    /**
     * Normally safe methods; legacy mutation actions still require a token.
     */
    protected const READ_ONLY_METHODS = ['HEAD', 'OPTIONS'];

    /**
     * Manager actions that change state even when they are reached through GET.
     *
     * The legacy dispatcher routes these to processors - and to page controllers, which are
     * easy to overlook because they carry no processor file - that delete, duplicate, publish,
     * execute or otherwise mutate content straight from the query string. Restricting
     * verification to POST would leave every one of them reachable from a plain `<img>` tag.
     */
    protected const MUTATING_GET_ACTIONS = [
        6,   // delete_content
        8,   // LogInOut - logout destroys the manager session
        21,  // delete_template
        24,  // save_snippet (?disabled= toggle)
        25,  // delete_snippet
        26,  // RefreshSite - publishes/unpublishes pending documents and clears the cache
        52,  // MoveDocument - reparents from $_REQUEST; the UI posts, but GET reaches it too
        54,  // optimize_table
        55,  // empty_table
        61,  // publish_content
        62,  // unpublish_content
        63,  // undelete_content
        64,  // remove_content
        67,  // remove_locks
        79,  // save_htmlsnippet (?disabled= toggle)
        80,  // delete_htmlsnippet
        90,  // DeleteUser - deletes a manager user straight from $_GET
        92,  // web_access_groups - add/remove group couplings from $_REQUEST['operation']
        94,  // duplicate_content
        96,  // duplicate_template
        97,  // duplicate_htmlsnippet
        98,  // duplicate_snippet
        103, // save_plugin (?disabled= toggle)
        104, // delete_plugin
        105, // duplicate_plugin
        109, // save_module (?disabled= toggle)
        110, // delete_module
        111, // duplicate_module
        112, // execute_module
        116, // delete_eventlog
        119, // purge_plugin
        303, // delete_tmplvars
        304, // duplicate_tmplvars
        501, // delete_category
    ];

    /**
     * Manager actions that render an ordinary page on GET but mutate state once a particular
     * query parameter is present.
     *
     * Listing these in MUTATING_GET_ACTIONS would demand a token for plain navigation to the
     * edit forms, so only requests carrying the triggering parameter are verified.
     */
    protected const MUTATING_GET_PARAMETERS = [
        2   => 'b', // dashboard - ?b=resetSysfilesChecksum accepts the checked files as they are
        35  => 'action', // UserRole - ?action=delete removes the role
        36  => 'action', // UserRole
        38  => 'action', // UserRole
        53  => 'opcache_reset', // SystemInfo - ?opcache_reset=1 resets OPcache
        113 => 'op', // module dependencies - ?op=add|del changes them from $_REQUEST
        120 => 'module_categories_manager', // category manager - [delete] removes a category
        121 => 'module_categories_manager', // category manager
        135 => 'action', // Permission - ?action=delete removes the permission
        136 => 'action', // PermissionsGroups - ?action=delete removes the group and its permissions
    ];

    /**
     * @param \Illuminate\Http\Request $request
     * @param Closure $next
     *
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        if ($this->requiresVerification($request) && !$this->tokensMatch($request)) {
            if ($this->isLoginForm($request)) {
                return $this->toSignedInManager($request);
            }

            return $this->reject($request);
        }

        return $next($request);
    }

    /**
     * The login form posts no token: it is drawn before there is a session to sign. When it posts into one that
     * is signed in already (the form stayed open while the browser signed in in another tab), refusing it would
     * leave the user before a form that cannot work.
     */
    protected function isLoginForm($request): bool
    {
        $action = $request->query('a');

        // `a` selects the login only on the dispatcher; other routes of the group ignore it
        return $request->getRealMethod() === 'POST' && is_scalar($action) && (string)$action === '0'
            && Manager::isActionDispatcher($request);
    }

    /**
     * Answers that login with the manager of the user who is signed in, as a login would. Its fields are never
     * read, so a cross-site post can neither sign in nor switch the user.
     */
    protected function toSignedInManager($request)
    {
        $url = $this->managerUrl();
        $headers = ['Cache-Control' => 'no-store'];
        if (CsrfMessage::wantsScriptResponse($request->server->all(), $request->request->all())) {
            return Response::make('Location: ' . $url, 200, $headers + ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        return Response::make('', 303, $headers + ['Location' => $url]);
    }

    protected function managerUrl(): string
    {
        return self::managerPath(defined('EVO_MANAGER_URL') ? (string)EVO_MANAGER_URL : null);
    }

    /**
     * The manager's path on this origin: behind a proxy that hides the scheme, EVO_MANAGER_URL can say http://.
     *
     * @internal
     */
    public static function managerPath(?string $managerUrl): string
    {
        $path = $managerUrl !== null ? parse_url($managerUrl, PHP_URL_PATH) : null;

        if (!is_string($path) || $path === '') {
            return 'index.php';
        }

        // `//host/` would be another site to the browser
        return str_starts_with($path, '/') ? '/' . ltrim($path, '/') : $path;
    }

    /**
     * Decides whether the request has to present a token.
     */
    protected function requiresVerification($request): bool
    {
        // Anonymous requests carry no privileges to abuse, and the login form is rendered
        // before a Manager session exists. Verifying them would break the login flow
        // without closing any cross-site vector.
        if (empty($_SESSION['mgrValidated'])) {
            return false;
        }

        $method = strtoupper((string)$request->method());

        if (!in_array($request->getRealMethod(), ['GET', 'HEAD', 'OPTIONS'], true)
            || ($method !== 'GET' && !in_array($method, self::READ_ONLY_METHODS, true))) {
            return true;
        }

        $action = $this->getActionId($request);

        // Explicitly stale tokens must not be ignored even on read-only pages.
        return $request->input('_token', $request->header('X-CSRF-TOKEN')) !== null
            || in_array($action, self::MUTATING_GET_ACTIONS, true)
            || ($action !== null && isset(self::MUTATING_GET_PARAMETERS[$action])
                && $request->query->has(self::MUTATING_GET_PARAMETERS[$action]));
    }

    /**
     * Compares the submitted token against the one held in the session.
     */
    protected function tokensMatch($request): bool
    {
        $sessionToken = $_SESSION['_token'] ?? null;
        $requestToken = $this->getRequestToken($request);

        if (!is_string($sessionToken) || $sessionToken === '' || $requestToken === '') {
            return false;
        }

        return hash_equals($sessionToken, $requestToken);
    }

    /**
     * Reads the token from the request body, the query string or the AJAX header.
     */
    protected function getRequestToken($request): string
    {
        // An explicitly empty/malformed field must not fall back to another credential.
        $token = $request->input('_token', $request->header('X-CSRF-TOKEN'));

        return is_string($token) ? $token : '';
    }

    /**
     * Resolves the requested action the same way the Manager dispatcher does.
     *
     * @param \Illuminate\Http\Request $request
     * @return int|null
     */
    protected function getActionId($request)
    {
        $value = $request->query('a', $request->input('a'));

        if (!is_scalar($value)) {
            return null;
        }

        $action = filter_var($value, FILTER_VALIDATE_INT, [
            'options' => [
                'min_range' => 1,
                'max_range' => 2000,
            ],
        ]);

        return $action === false ? null : (int)$action;
    }

    /**
     * Builds the rejection response. Legacy XHR callers require JSON even when
     * their Accept header prefers HTML; a form that posts in the background gets the plain text it
     * shows, and a page goes on to the start page of the manager.
     */
    protected function reject($request)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return Response::json(CsrfMessage::payload(), 403, ['Cache-Control' => 'no-store']);
        }

        if (CsrfMessage::wantsScriptResponse($request->server->all(), $request->request->all())) {
            return Response::make(
                CsrfMessage::text(),
                403,
                ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'no-store']
            );
        }

        // Rejected operations, including mutating GET actions, must never be replayed. The token of
        // a page is spent and a reload sends it again, so the page says why and opens the start page,
        // which hands out the current token.
        return Response::make(
            CsrfMessage::page($this->managerUrl()),
            403,
            ['Content-Type' => 'text/html; charset=UTF-8', 'Cache-Control' => 'no-store']
        );
    }
}
