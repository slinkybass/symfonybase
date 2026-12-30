<?php

namespace App\ApiPlatform\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Entity\Config;
use App\Repository\ConfigRepository;

/**
 * Loads the singleton `Config` row for `GET`/`PATCH /api/config` and `/api/settings`.
 *
 * @implements ProviderInterface<Config>
 */
final readonly class ConfigProvider implements ProviderInterface
{
    public function __construct(
        private ConfigRepository $configRepository,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ?Config
    {
        return $this->configRepository->filterFirst();
    }
}
