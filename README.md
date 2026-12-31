# Device

<img src="https://structure.hu/img/resist.png" alt="" align="left" height="70">

__Simple server-side mobile detector for Symfony + Twig__  
[github.com/resist/device](https://github.com/resist/device/)  
© resist

---

[![Tests](https://github.com/resist/device/actions/workflows/tests.yml/badge.svg)](https://github.com/resist/device/actions/workflows/tests.yml)
[![PHPStan](https://github.com/resist/device/actions/workflows/phpstan.yml/badge.svg)](https://github.com/resist/device/actions/workflows/phpstan.yml)

---

Tells phones apart from everything else, so the server can render a lighter, mobile layout.
Light-weight, no device database: it aims at the common browsers, not at a 100% hit rate.

## Install

```shell
composer require resist/device
```

Requires PHP 8.5+, Symfony HttpFoundation 8.2+ and Twig 3.32+.

## Usage

Register the service and the optional Twig extension:

```yaml
# config/services.yaml

resist\Device\Device:
resist\Device\TwigDevice:
    tags: ['twig.extension']
```

In PHP, inject `Device` and call `isMobile(): bool`:

```php
public function __construct(private Device $device) {}

$limit = $this->device->isMobile() ? 10 : 100;
```

In Twig:

```twig
{{ is_mobile() ? 'Short' : 'Long title' }}
```

Without a `RequestStack`, check a `Request` directly: `Device::isMobileRequest($request)`.

## Detection

1. **`Sec-CH-UA-Mobile` client hint**: `?1` is mobile, `?0` is not. Chromium based browsers
   (Chrome, Edge, Samsung Internet, Opera) send it on every HTTPS request.
2. **`User-Agent`** contains `Mobi` (as [MDN recommends](https://developer.mozilla.org/en-US/docs/Web/HTTP/Guides/Browser_detection_using_the_user_agent#mobile_tablet_or_desktop)),
   except iPads. This covers Safari and Firefox, and Chromium over plain HTTP.

| Device                                           | `isMobile()` |
|--------------------------------------------------|--------------|
| Android and iOS phones, in-app browsers, WebView | `true`       |
| Googlebot Smartphone                             | `true`       |
| Tablets (Android, iPad)                          | `false`      |
| Phone in "desktop site" mode                     | `false`      |
| Desktop, other bots, CLI, no request             | `false`      |

The main request is read on each call (the result is cached per request), so the service works
in sub-requests and in long-running workers (FrankenPHP, RoadRunner) too.

## Limitations

- iPadOS 13+ Safari sends a macOS User-Agent, so iPads are always seen as desktop. Tablets are treated
  as desktop for consistency.
- Exotic and legacy browsers (Opera Mini, BlackBerry, Windows Phone, feature phones) are not targeted.
- **HTTP caching**: if a reverse proxy or CDN caches the rendered pages, add the
  `Vary: Sec-CH-UA-Mobile, User-Agent` response header, or the first visitor's layout is served to everyone.

## Tests

```shell
composer test
composer phpstan
```
