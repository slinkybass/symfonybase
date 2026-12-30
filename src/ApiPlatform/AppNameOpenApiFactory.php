<?php

namespace App\ApiPlatform;

use ApiPlatform\OpenApi\Factory\OpenApiFactoryInterface;
use ApiPlatform\OpenApi\OpenApi;
use App\Service\ConfigService;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\AutowireDecorated;

/**
 * Uses `API` + `AppConfig::appName` as the OpenAPI title so `/api/docs` follows Settings.
 */
#[AsDecorator(decorates: 'api_platform.openapi.factory')]
final readonly class AppNameOpenApiFactory implements OpenApiFactoryInterface
{
    public function __construct(
        #[AutowireDecorated]
        private OpenApiFactoryInterface $decorated,
        private ConfigService $configService,
    ) {
    }

    /**
     * @param array<string, mixed> $context
     */
    public function __invoke(array $context = []): OpenApi
    {
        $openApi = ($this->decorated)($context);

        return $openApi->withInfo($openApi->getInfo()->withTitle('API '.$this->configService->get()->appName));
    }
}
