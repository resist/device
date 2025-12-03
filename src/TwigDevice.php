<?php declare(strict_types=1);
/**
 * Device: Simple mobile detector for Symfony
 * (c) 2021-2025 resist
 */

namespace resist\Device;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class TwigDevice extends AbstractExtension
{
    public function __construct(
        private Device $deviceService,
    )
    {
    }

    public function getFunctions(): array
    {
        $deviceService = $this->deviceService;
        
        return [
            new TwigFunction('is_mobile', static function() use ($deviceService): bool
            {
                return $deviceService->isMobile();
            }),
        ];
    }
}
