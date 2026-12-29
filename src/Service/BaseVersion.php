<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Reads the platform version from the committed `VERSION` file (base commit count).
 *
 * Clones inherit the file on merge; do not compute this from the clone `HEAD`.
 */
final readonly class BaseVersion
{
    public function __construct(
        #[Autowire('%kernel.project_dir%')]
        private string $projectDir,
    ) {
    }

    public function current(): ?string
    {
        $path = $this->projectDir.'/VERSION';
        if (!is_readable($path)) {
            return null;
        }

        $value = trim((string) file_get_contents($path));

        return '' !== $value && ctype_digit($value) ? $value : null;
    }
}
