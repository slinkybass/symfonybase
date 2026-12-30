<?php

namespace App\Tests\Unit\ApiPlatform;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\HttpOperation;
use ApiPlatform\Metadata\Operations;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Resource\Factory\ResourceMetadataCollectionFactoryInterface;
use ApiPlatform\Metadata\Resource\ResourceMetadataCollection;
use App\ApiPlatform\CrudSecurityResourceMetadataCollectionFactory;
use App\Service\RolePermissions;
use App\Tests\Fixtures\Entity\ApiOrphanItem;
use App\Tests\Fixtures\Entity\ApiTestItem;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\KernelInterface;

final class CrudSecurityResourceMetadataCollectionFactoryTest extends TestCase
{
    public function testAssignsCrudPermissionsWhenSecurityIsMissing(): void
    {
        $factory = $this->factory(ApiTestItem::class, [
            new GetCollection(),
            new Get(),
            new Post(),
        ]);

        $operations = $factory->create(ApiTestItem::class)[0]->getOperations();
        self::assertNotNull($operations);

        $byClass = [];
        foreach ($operations as $operation) {
            self::assertInstanceOf(HttpOperation::class, $operation);
            $byClass[$operation::class] = $operation->getSecurity();
        }

        self::assertSame("is_granted('crud_apiTestItem')", $byClass[GetCollection::class]);
        self::assertSame("is_granted('crud_apiTestItem_detail')", $byClass[Get::class]);
        self::assertSame("is_granted('crud_apiTestItem_new')", $byClass[Post::class]);
    }

    public function testKeepsExplicitSecurity(): void
    {
        $factory = $this->factory(ApiTestItem::class, [
            new GetCollection(security: "is_granted('ROLE_USER')"),
        ]);

        $operation = $factory->create(ApiTestItem::class)[0]->getOperations()?->getIterator()->current();
        self::assertInstanceOf(HttpOperation::class, $operation);
        self::assertSame("is_granted('ROLE_USER')", $operation->getSecurity());
    }

    public function testMapsShortNameToCrudPermission(): void
    {
        $decorated = $this->createStub(ResourceMetadataCollectionFactoryInterface::class);
        $decorated->method('create')->willReturnCallback(static function () {
            $resource = (new ApiResource(shortName: 'Settings'))->withOperations(new Operations([new Get()]));
            $collection = new ResourceMetadataCollection(\App\Entity\Config::class);
            $collection[] = $resource;

            return $collection;
        });

        $kernel = $this->createStub(KernelInterface::class);
        $kernel->method('getProjectDir')->willReturn(dirname(__DIR__, 3));
        $kernel->method('getEnvironment')->willReturn('test');

        $factory = new CrudSecurityResourceMetadataCollectionFactory($decorated, new RolePermissions($kernel));
        $operation = $factory->create(\App\Entity\Config::class)[0]->getOperations()?->getIterator()->current();
        self::assertInstanceOf(HttpOperation::class, $operation);
        self::assertSame("is_granted('crud_settings')", $operation->getSecurity());
    }

    public function testFallsBackToCrudWhenDetailPermissionIsMissing(): void
    {
        $factory = $this->factory(\App\Entity\Config::class, [new Get()]);

        $operation = $factory->create(\App\Entity\Config::class)[0]->getOperations()?->getIterator()->current();
        self::assertInstanceOf(HttpOperation::class, $operation);
        self::assertSame("is_granted('crud_config')", $operation->getSecurity());
    }

    public function testDeniesResourceWithoutMatchingCrud(): void
    {
        $factory = $this->factory(ApiOrphanItem::class, [new GetCollection()]);

        $operation = $factory->create(ApiOrphanItem::class)[0]->getOperations()?->getIterator()->current();
        self::assertInstanceOf(HttpOperation::class, $operation);
        self::assertSame('false', $operation->getSecurity());
    }

    public function testLeavesVendorResourcesUnchanged(): void
    {
        $resourceClass = \ApiPlatform\State\ApiResource\Error::class;
        $factory = $this->factory($resourceClass, [new Get()]);

        $operation = $factory->create($resourceClass)[0]->getOperations()?->getIterator()->current();
        self::assertInstanceOf(HttpOperation::class, $operation);
        self::assertNull($operation->getSecurity());
    }

    /**
     * @param list<HttpOperation> $operations
     */
    private function factory(string $resourceClass, array $operations): CrudSecurityResourceMetadataCollectionFactory
    {
        $decorated = $this->createStub(ResourceMetadataCollectionFactoryInterface::class);
        $decorated->method('create')->willReturnCallback(static function () use ($resourceClass, $operations) {
            $resource = (new ApiResource())->withOperations(new Operations($operations));
            $collection = new ResourceMetadataCollection($resourceClass);
            $collection[] = $resource;

            return $collection;
        });

        $kernel = $this->createStub(KernelInterface::class);
        $kernel->method('getProjectDir')->willReturn(dirname(__DIR__, 3));
        $kernel->method('getEnvironment')->willReturn('test');

        return new CrudSecurityResourceMetadataCollectionFactory($decorated, new RolePermissions($kernel));
    }
}
