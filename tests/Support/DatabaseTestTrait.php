<?php

namespace App\Tests\Support;

use App\Service\RolePermissions;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Bundle\FrameworkBundle\Test\TestContainer;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Contracts\Cache\CacheInterface;

/**
 * Rebuilds the schema and clears `app_config` for isolated functional tests.
 *
 * @phpstan-require-extends KernelTestCase
 *
 * @method static TestContainer|ContainerInterface getContainer()
 */
trait DatabaseTestTrait
{
    private ?EntityFactory $factory = null;

    protected function resetDatabase(): void
    {
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get('doctrine')->getManager();
        $metadata = $em->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($em);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        static::getContainer()->get(CacheInterface::class)->delete('app_config');
        $this->factory = null;
    }

    protected function factory(): EntityFactory
    {
        return $this->factory ??= new EntityFactory(
            static::getContainer()->get('doctrine')->getManager(),
            static::getContainer()->get(UserPasswordHasherInterface::class),
            static::getContainer()->get(RolePermissions::class),
        );
    }

    /**
     * Submits the first form on the current page without relying on translated button labels.
     *
     * @param array<string, mixed> $values
     */
    protected function submitFormValues(KernelBrowser $client, array $values): void
    {
        $form = $client->getCrawler()->filter('form')->form($values);
        $client->submit($form);
    }
}
