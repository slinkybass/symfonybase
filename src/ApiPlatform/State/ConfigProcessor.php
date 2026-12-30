<?php

namespace App\ApiPlatform\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Config;
use App\Entity\Role;
use App\Repository\ConfigRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\Serializer\Attribute\Groups;

/**
 * Writes `PATCH /api/config` and `PATCH /api/settings` onto the singleton `Config` row.
 *
 * @implements ProcessorInterface<mixed, Config>
 */
final readonly class ConfigProcessor implements ProcessorInterface
{
    public function __construct(
        private ConfigRepository $configRepository,
        private EntityManagerInterface $em,
        private PropertyAccessorInterface $propertyAccessor,
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private ProcessorInterface $persistProcessor,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Config
    {
        $config = $this->configRepository->filterFirst();
        if (!$config instanceof Config) {
            throw new NotFoundHttpException();
        }

        $request = $context['request'] ?? null;
        if (!$request instanceof Request) {
            throw new BadRequestHttpException('Expected a JSON object.');
        }

        $payload = json_decode($request->getContent(), true);
        if (!\is_array($payload)) {
            throw new BadRequestHttpException('Expected a JSON object.');
        }

        $writeGroups = $operation->getDenormalizationContext()['groups'] ?? [];
        if (!\is_array($writeGroups)) {
            $writeGroups = [];
        }

        foreach ($payload as $field => $value) {
            if (!\is_string($field) || !$this->propertyAccessor->isWritable($config, $field) || !$this->isWritableInGroups($field, $writeGroups)) {
                continue;
            }
            if ('roleDefaultRegister' === $field) {
                $value = $this->resolveRole($value);
            }
            $this->propertyAccessor->setValue($config, $field, $value);
        }

        $this->persistProcessor->process($config, $operation, $uriVariables, $context);

        return $config;
    }

    /**
     * @param list<mixed> $groups
     */
    private function isWritableInGroups(string $field, array $groups): bool
    {
        if ([] === $groups || !property_exists(Config::class, $field)) {
            return [] === $groups;
        }

        foreach ((new \ReflectionProperty(Config::class, $field))->getAttributes(Groups::class) as $attribute) {
            if ([] !== array_intersect($groups, $attribute->newInstance()->groups)) {
                return true;
            }
        }

        return false;
    }

    private function resolveRole(mixed $value): ?Role
    {
        if (null === $value || '' === $value) {
            return null;
        }
        if (\is_array($value) && isset($value['id'])) {
            $value = $value['id'];
        }
        if (!\is_int($value) && !(\is_string($value) && ctype_digit($value))) {
            throw new BadRequestHttpException('Invalid identifier for "roleDefaultRegister".');
        }
        $role = $this->em->find(Role::class, (int) $value);
        if (!$role instanceof Role) {
            throw new BadRequestHttpException('Unknown identifier for "roleDefaultRegister".');
        }

        return $role;
    }
}
