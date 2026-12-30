<?php

namespace App\ApiPlatform;

use ApiPlatform\Metadata\CollectionOperationInterface;
use ApiPlatform\Metadata\HttpOperation;
use ApiPlatform\Metadata\Operations;
use ApiPlatform\Metadata\Resource\Factory\ResourceMetadataCollectionFactoryInterface;
use ApiPlatform\Metadata\Resource\ResourceMetadataCollection;
use App\Security\Permission;
use App\Service\RolePermissions;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\AutowireDecorated;

/**
 * Maps API Platform operations without an explicit `security` expression onto the `crud_*` permission tree.
 *
 * The CRUD key is the resource `shortName` (falling back to the class short name).
 * Operations whose CRUD permission id is missing are denied (`security: "false"`).
 */
#[AsDecorator(decorates: 'api_platform.metadata.resource.metadata_collection_factory')]
final readonly class CrudSecurityResourceMetadataCollectionFactory implements ResourceMetadataCollectionFactoryInterface
{
    public function __construct(
        #[AutowireDecorated]
        private ResourceMetadataCollectionFactoryInterface $decorated,
        private RolePermissions $rolePermissions,
    ) {
    }

    public function create(string $resourceClass): ResourceMetadataCollection
    {
        $collection = $this->decorated->create($resourceClass);
        // Leave API Platform internals (Error, Entrypoint, docs) untouched so error responses can render.
        if (!str_starts_with($resourceClass, 'App\\')) {
            return $collection;
        }

        $permissions = array_fill_keys($this->rolePermissions->getPermissions(), true);

        foreach ($collection as $index => $resource) {
            $operations = $resource->getOperations();
            if (null === $operations) {
                continue;
            }

            $secured = [];
            foreach ($operations as $name => $operation) {
                if (null !== $operation->getSecurity()) {
                    $secured[$name] = $operation;
                    continue;
                }

                $secured[$name] = $operation->withSecurity($this->securityFor($operation, $resourceClass, $permissions, $resource->getShortName()));
            }

            $collection[$index] = $resource->withOperations(new Operations($secured));
        }

        return $collection;
    }

    /**
     * @param array<string, true> $permissions
     */
    private function securityFor(HttpOperation $operation, string $resourceClass, array $permissions, ?string $shortName = null): string
    {
        $class = $operation->getClass() ?? $resourceClass;
        $method = strtoupper($operation->getMethod());
        $entity = lcfirst($shortName ?? $operation->getShortName() ?? (new \ReflectionClass($class))->getShortName());

        $permission = match (true) {
            \in_array($method, ['GET', 'HEAD'], true) && $operation instanceof CollectionOperationInterface => Permission::crud($entity),
            \in_array($method, ['GET', 'HEAD'], true) => Permission::crudAction($entity, 'detail'),
            'POST' === $method => Permission::crudAction($entity, 'new'),
            \in_array($method, ['PATCH', 'PUT'], true) => Permission::crudAction($entity, 'edit'),
            'DELETE' === $method => Permission::crudAction($entity, 'delete'),
            default => null,
        };

        if ((null === $permission || !isset($permissions[$permission])) && \in_array($method, ['GET', 'HEAD', 'PATCH', 'PUT'], true)) {
            $permission = Permission::crud($entity);
        }

        if (null === $permission || !isset($permissions[$permission])) {
            return 'false';
        }

        return \sprintf("is_granted('%s')", $permission);
    }
}
