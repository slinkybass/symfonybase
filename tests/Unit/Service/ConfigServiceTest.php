<?php

namespace App\Tests\Unit\Service;

use App\Entity\Config;
use App\Entity\Role;
use App\Model\AppConfig;
use App\Repository\ConfigRepository;
use App\Service\ConfigService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\AssetMapper\AssetMapperInterface;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

final class ConfigServiceTest extends TestCase
{
    public function testReturnsDefaultsWhenNoConfigRow(): void
    {
        $service = $this->service(null);

        $config = $service->get();

        self::assertSame('Symfony Base', $config->appName);
        self::assertFalse($config->enablePublic);
        self::assertFalse($config->enableApi);
        self::assertFalse($config->enableRegister);
        self::assertFalse($config->enableResetPassword);
        self::assertNull($config->roleDefaultRegisterId);
        self::assertSame('/mapped/logo.png', $config->appLogo);
        self::assertSame('/mapped/favicon.png', $config->appFavicon);
    }

    public function testOverridesFromConfigEntityUseRoleIdNotEntity(): void
    {
        $role = $this->createStub(Role::class);
        $role->method('getId')->willReturn(42);

        $db = new Config();
        $db->setAppName('Kit');
        $db->setEnablePublic(true);
        $db->setEnableApi(true);
        $db->setEnableRegister(true);
        $db->setRoleDefaultRegister($role);

        $config = $this->service($db)->get();

        self::assertSame('Kit', $config->appName);
        self::assertTrue($config->enablePublic);
        self::assertTrue($config->enableApi);
        self::assertTrue($config->enableRegister);
        self::assertSame(42, $config->roleDefaultRegisterId);
    }

    public function testCachesResultUntilDeleted(): void
    {
        $repo = $this->createMock(ConfigRepository::class);
        $repo->expects(self::once())->method('filterFirst')->willReturn(null);

        $cache = new ArrayAdapter();
        $assets = $this->createStub(AssetMapperInterface::class);
        $assets->method('getPublicPath')->willReturnCallback(static fn (string $path) => '/'.$path);

        $service = new ConfigService($cache, $repo, $assets);
        $first = $service->get();
        $second = $service->get();

        self::assertEquals($first, $second);

        $cache->delete('app_config');
        $repo2 = $this->createMock(ConfigRepository::class);
        $repo2->expects(self::once())->method('filterFirst')->willReturn(null);
        $service2 = new ConfigService($cache, $repo2, $assets);
        $third = $service2->get();

        self::assertInstanceOf(AppConfig::class, $third);
        self::assertSame('Symfony Base', $third->appName);
    }

    private function service(?Config $dbConfig): ConfigService
    {
        $repo = $this->createStub(ConfigRepository::class);
        $repo->method('filterFirst')->willReturn($dbConfig);

        $assets = $this->createStub(AssetMapperInterface::class);
        $assets->method('getPublicPath')->willReturnMap([
            ['images/logo.png', '/mapped/logo.png'],
            ['images/favicon.png', '/mapped/favicon.png'],
        ]);

        return new ConfigService(new ArrayAdapter(), $repo, $assets);
    }
}
