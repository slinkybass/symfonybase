<?php

namespace App\EventSubscriber;

use App\Service\ConfigService;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;

/**
 * Hides the JSON API when `AppConfig::enableApi` is off: every `api` firewall request returns 404 problem+json.
 */
final class ApiAccessSubscriber
{
    public function __construct(
        private readonly Security $security,
        private readonly ConfigService $configService,
    ) {
    }

    #[AsEventListener(priority: 10)]
    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        if ('api' !== $this->security->getFirewallConfig($request)?->getName()) {
            return;
        }

        if ($this->configService->get()->enableApi) {
            return;
        }

        $event->setResponse(new JsonResponse(
            ['title' => 'Not Found', 'status' => 404],
            JsonResponse::HTTP_NOT_FOUND,
            ['Content-Type' => 'application/problem+json'],
        ));
    }
}
