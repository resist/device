<?php declare(strict_types=1);
/**
 * Device: Simple mobile detector for Symfony
 * (c) 2021-2026 resist
 */

namespace resist\Device;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class TwigDevice extends AbstractExtension
{
    public function __construct(
        private readonly Device $device,
    )
    {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('is_mobile', $this->device->isMobile(...)),
        ];
    }
}
