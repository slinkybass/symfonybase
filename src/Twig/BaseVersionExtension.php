<?php

namespace App\Twig;

use App\Service\BaseVersion;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;

/**
 * Exposes the platform `VERSION` value to Twig as `baseVersion`.
 */
class BaseVersionExtension extends AbstractExtension implements GlobalsInterface
{
    public function __construct(private readonly BaseVersion $baseVersion)
    {
    }

    /**
     * @return array{baseVersion: string|null}
     */
    public function getGlobals(): array
    {
        return [
            'baseVersion' => $this->baseVersion->current(),
        ];
    }
}
