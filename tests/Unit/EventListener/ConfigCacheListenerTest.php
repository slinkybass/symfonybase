<?php

namespace App\Tests\Unit\EventListener;

use App\Entity\Config;
use App\EventListener\ConfigCacheListener;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Cache\CacheInterface;

final class ConfigCacheListenerTest extends TestCase
{
    public function testInvalidateDeletesAppConfigCacheKey(): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $cache->expects(self::once())->method('delete')->with('app_config');

        $listener = new ConfigCacheListener($cache);
        $listener->invalidate(new Config());
    }
}
