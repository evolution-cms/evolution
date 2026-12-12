<?php declare(strict_types=1);

namespace EvolutionCMS\Support;

/**
 * The referer check of the manager (`validate_referer`).
 *
 * A request passes when its Referer starts with the site URL. Without a Referer, a GET passes and
 * any other method is refused - unless the browser vouches for it with `Sec-Fetch-Site: same-origin`,
 * which no Referrer-Policy removes: a proxy or host that sends `Referrer-Policy: no-referrer` would
 * otherwise get every manager POST refused, the login form first. A foreign Referer is refused,
 * except on the browser's own visit to the manager's start page (see isManagerLanding()).
 *
 * The site URL takes its scheme from what PHP sees (HTTPS, HTTPS_PORT, X-Forwarded-Proto). Behind a
 * proxy that ends TLS without saying so, that is http while the browser's Referer says https; the
 * "Server type" setting (`server_protocol` = https) declares the site https, so the https form of the
 * site URL counts as well. It never makes http count for an https site.
 *
 * @since 3.5.9
 */
final class ManagerReferer
{
    /**
     * @param array<string, mixed> $server A `$_SERVER`-shaped array.
     * @param string|null $managerUrl The manager URL (`EVO_MANAGER_URL`), for isManagerLanding().
     */
    public static function allows(
        array $server,
        string $siteUrl,
        string $serverProtocol = 'http',
        ?string $managerUrl = null
    ): bool {
        $referer = $server['HTTP_REFERER'] ?? null;

        if (is_string($referer) && $referer !== '') {
            foreach (self::siteUrls($siteUrl, $serverProtocol) as $url) {
                if (stripos($referer, $url) === 0) {
                    return true;
                }
            }

            return $managerUrl !== null && self::isManagerLanding($server, $managerUrl);
        }

        if (strtolower((string)($server['HTTP_SEC_FETCH_SITE'] ?? '')) === 'same-origin') {
            return true;
        }

        // an empty Referer header was refused even on GET; only an absent one lets a GET through
        return $referer === null && strtoupper((string)($server['REQUEST_METHOD'] ?? 'GET')) === 'GET';
    }

    /**
     * Whether the browser itself opens the manager's start page: a top-level GET of the bare manager
     * URL, without a query. A sign-in through another site (OAuth) ends with a redirect there, and
     * the browser keeps that site's Referer on it. The page does nothing a typed URL would not do;
     * `Sec-Fetch-Dest: document` keeps it out of frames, and any action (`?a=`) stays checked.
     *
     * @param array<string, mixed> $server A `$_SERVER`-shaped array.
     * @since 3.5.13
     */
    public static function isManagerLanding(array $server, string $managerUrl): bool
    {
        if (strtoupper((string)($server['REQUEST_METHOD'] ?? '')) !== 'GET'
            || strtolower((string)($server['HTTP_SEC_FETCH_MODE'] ?? '')) !== 'navigate'
            || strtolower((string)($server['HTTP_SEC_FETCH_DEST'] ?? '')) !== 'document'
            || (string)($server['QUERY_STRING'] ?? '') !== ''
        ) {
            return false;
        }

        $uri = (string)($server['REQUEST_URI'] ?? '');
        if ($uri === '' || str_contains($uri, '?') || str_contains($uri, '#')) {
            return false;
        }

        $managerPath = (string)parse_url($managerUrl, PHP_URL_PATH);

        return $managerPath !== '' && ($uri === $managerPath || $uri === $managerPath . 'index.php');
    }

    /**
     * @return list<string>
     */
    public static function siteUrls(string $siteUrl, string $serverProtocol = 'http'): array
    {
        $urls = [$siteUrl];
        if (strtolower(trim($serverProtocol)) === 'https' && stripos($siteUrl, 'http://') === 0) {
            $urls[] = 'https://' . substr($siteUrl, 7);
        }

        return $urls;
    }
}
