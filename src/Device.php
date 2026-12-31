<?php declare(strict_types=1);
/**
 * Device: Simple mobile detector for Symfony
 * (c) 2021-2026 resist
 */

namespace resist\Device;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Detects phones from the request headers. Tablets and "desktop site" mode count as desktop.
 *
 * 1. `Sec-CH-UA-Mobile` client hint (Chromium based browsers over HTTPS): `?1` is mobile, `?0` is not.
 * 2. Otherwise the `User-Agent` contains `Mobi` (MDN recommendation), except iPads.
 */
final class Device
{
    public const string UA_MOBILE = '/mobi/i';
    public const string UA_TABLET = '/ipad/i';

    /** @var \WeakMap<Request, bool> */
    private \WeakMap $cache;

    public function __construct(
        private readonly RequestStack $requestStack,
    )
    {
        $this->cache = new \WeakMap();
    }

    public function isMobile(): bool
    {
        $request = $this->requestStack->getMainRequest();
        if ($request === null) {
            return false;
        }

        return $this->cache[$request] ??= self::isMobileRequest($request);
    }

    public static function isMobileRequest(Request $request): bool
    {
        $hint = $request->headers->get('sec-ch-ua-mobile');
        if ($hint === '?1') {
            return true;
        }
        if ($hint === '?0') {
            return false;
        }

        $agent = $request->headers->get('user-agent') ?? '';

        return preg_match(self::UA_MOBILE, $agent) === 1
            && preg_match(self::UA_TABLET, $agent) !== 1;
    }
}
