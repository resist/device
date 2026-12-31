<?php declare(strict_types=1);

use resist\Device\Device;
use resist\Device\TwigDevice;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Tester\Assert;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

require __DIR__ . '/bootstrap.php';

/**
 * @param array<string, string> $headers
 */
function request(array $headers): Request
{
    $request = new Request();
    $request->headers->add($headers);

    return $request;
}

function device(?Request $request): Device
{
    $requestStack = new RequestStack();
    if ($request !== null) {
        $requestStack->push($request);
    }

    return new Device($requestStack);
}

// User-Agent only: [user agent, expected]
$cases = [
    // Phones
    ['Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Mobile Safari/537.36', true],
    ['Mozilla/5.0 (Linux; Android 14; SM-S921B) AppleWebKit/537.36 (KHTML, like Gecko) SamsungBrowser/29.0 Chrome/136.0.0.0 Mobile Safari/537.36', true],
    ['Mozilla/5.0 (Android 15; Mobile; rv:146.0) Gecko/146.0 Firefox/146.0', true],
    ['Mozilla/5.0 (iPhone; CPU iPhone OS 18_6 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.6 Mobile/15E148 Safari/604.1', true],
    ['Mozilla/5.0 (iPhone; CPU iPhone OS 18_6 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/143.0.7499.92 Mobile/15E148 Safari/604.1', true],
    ['Mozilla/5.0 (iPhone; CPU iPhone OS 18_6 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/22G86 [FBAN/FBIOS;FBAV/530.0.0.40.92]', true],
    ['Mozilla/5.0 (Linux; Android 14; Pixel 8 Build/AP2A.240805.005; wv) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/143.0.0.0 Mobile Safari/537.36', true],
    ['Mozilla/5.0 (Linux; Android 6.0.1; Nexus 5X Build/MMB29P) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Mobile Safari/537.36 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)', true],
    // Tablets
    ['Mozilla/5.0 (Linux; Android 14; SM-X710) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', false],
    ['Mozilla/5.0 (Android 14; Tablet; rv:146.0) Gecko/146.0 Firefox/146.0', false],
    ['Mozilla/5.0 (iPad; CPU OS 12_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/12.1.2 Mobile/15E148 Safari/604.1', false],
    ['Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.6 Safari/605.1.15', false],
    // Desktops and bots
    ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', false],
    ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36 Edg/143.0.0.0', false],
    ['Mozilla/5.0 (X11; Linux x86_64; rv:146.0) Gecko/20100101 Firefox/146.0', false],
    ['Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', false],
    ['Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)', false],
    ['curl/8.5.0', false],
    ['', false],
];
foreach ($cases as [$agent, $expected]) {
    Assert::same($expected, device(request(['User-Agent' => $agent]))->isMobile(), $agent);
}

// Sec-CH-UA-Mobile client hint wins over the User-Agent
$desktopAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36';
$mobileAgent = 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Mobile Safari/537.36';
Assert::true(device(request(['Sec-CH-UA-Mobile' => '?1', 'User-Agent' => $mobileAgent]))->isMobile());
Assert::true(device(request(['Sec-CH-UA-Mobile' => '?1', 'User-Agent' => $desktopAgent]))->isMobile());
Assert::false(device(request(['Sec-CH-UA-Mobile' => '?0', 'User-Agent' => $mobileAgent]))->isMobile(), 'Android tablet or "desktop site" mode');
Assert::true(device(request(['Sec-CH-UA-Mobile' => 'invalid', 'User-Agent' => $mobileAgent]))->isMobile(), 'invalid hint falls back to User-Agent');

// Header names are case-insensitive
Assert::true(device(request(['user-agent' => $mobileAgent]))->isMobile());
Assert::true(device(request(['USER-AGENT' => $mobileAgent]))->isMobile());

// From server variables, as in a real request
Assert::true(device(new Request(server: ['HTTP_USER_AGENT' => $mobileAgent]))->isMobile());
Assert::true(device(new Request(server: ['HTTP_SEC_CH_UA_MOBILE' => '?1']))->isMobile());

// No request (CLI, before the request is pushed)
Assert::false(device(null)->isMobile());

// The request is read on each call, not in the constructor
$requestStack = new RequestStack();
$device = new Device($requestStack);
Assert::false($device->isMobile());
$requestStack->push(request(['User-Agent' => $mobileAgent]));
Assert::true($device->isMobile());
$requestStack->pop();
$requestStack->push(request(['User-Agent' => $desktopAgent]));
Assert::false($device->isMobile(), 'next request in a long-running worker');

// Main request decides, not a sub-request
$requestStack = new RequestStack();
$requestStack->push(request(['User-Agent' => $mobileAgent]));
$requestStack->push(request([]));
Assert::true((new Device($requestStack))->isMobile());

// Static helper
Assert::true(Device::isMobileRequest(request(['User-Agent' => $mobileAgent])));
Assert::false(Device::isMobileRequest(request(['User-Agent' => $desktopAgent])));

// Twig function
$twig = new Environment(new ArrayLoader(['t' => '{{ is_mobile() ? "mobile" : "desktop" }}']));
$twig->addExtension(new TwigDevice(device(request(['User-Agent' => $mobileAgent]))));
Assert::same('mobile', $twig->render('t'));

$twig = new Environment(new ArrayLoader(['t' => '{{ is_mobile() ? "mobile" : "desktop" }}']));
$twig->addExtension(new TwigDevice(device(request(['User-Agent' => $desktopAgent]))));
Assert::same('desktop', $twig->render('t'));
