<?php

declare(strict_types=1);

namespace Switon\Search\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use Switon\Core\WebFetcherInterface;
use Switon\Search\ServiceProvider;
use Switon\Search\SiteDiscoveryInterface;
use Switon\Search\SitesInterface;
use Switon\Search\Tests\ToolTestCase;

#[CoversClass(ServiceProvider::class)]
class ServiceProviderTest extends ToolTestCase
{
    public function testPackageToolsCanBeDiscoveredWithoutABrowser(): void
    {
        $this->container->remove(WebFetcherInterface::class);
        $package = json_decode(file_get_contents(dirname(__DIR__, 2) . '/composer.json'), true, flags: JSON_THROW_ON_ERROR);
        foreach ($package['extra']['switon']['tools'] as $name => $class) {
            $tool = $this->container->get($class);
            $this->assertNotNull($tool->schema($name), $name);
        }
    }

    public function testBootDiscoversSitesThenReloads(): void
    {
        $order = [];
        $discovery = new class ($order) implements SiteDiscoveryInterface {
            /** @param list<string> $order */
            public function __construct(private array &$order)
            {
            }

            public function discover(): void
            {
                $this->order[] = 'discover';
            }
        };
        $sites = $this->createMock(SitesInterface::class);
        $sites->expects($this->once())->method('reload')->willReturnCallback(
            function () use (&$order): void {
                $order[] = 'reload';
            },
        );

        $this->make(ServiceProvider::class, [
            'siteDiscovery' => $discovery,
            'sites' => $sites,
        ])->boot();

        $this->assertSame(['discover', 'reload'], $order);
    }

    public function testRegisterDoesNotDiscoverOrReload(): void
    {
        $discovery = $this->createMock(SiteDiscoveryInterface::class);
        $discovery->expects($this->never())->method('discover');
        $sites = $this->createMock(SitesInterface::class);
        $sites->expects($this->never())->method('reload');

        $this->make(ServiceProvider::class, [
            'siteDiscovery' => $discovery,
            'sites' => $sites,
        ])->register($this->container);
    }
}
