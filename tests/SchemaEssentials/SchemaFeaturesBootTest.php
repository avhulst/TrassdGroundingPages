<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages\Tests\SchemaEssentials;

use Contao\CalendarBundle\ContaoCalendarBundle;
use Contao\CoreBundle\ContaoCoreBundle;
use Contao\FaqBundle\ContaoFaqBundle;
use Contao\NewsBundle\ContaoNewsBundle;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Trassd\Contao\GroundingPages\TrassdGroundingPagesBundle;

class SchemaFeaturesBootTest extends TestCase
{
    public function testAllFeaturesAreEnabledByDefault(): void
    {
        $container = $this->loadExtension([]);

        foreach (['website', 'breadcrumb', 'author'] as $feature) {
            $this->assertTrue($container->getParameter("trassd_grounding_pages.$feature.enabled"));

            foreach (TrassdGroundingPagesBundle::FEATURE_SERVICES[$feature] as $serviceId) {
                $this->assertTrue($container->hasDefinition($serviceId), $serviceId);
            }
        }
    }

    #[DataProvider('featureProvider')]
    public function testDisabledFeatureRemovesItsServices(string $feature): void
    {
        $container = $this->loadExtension([$feature => ['enabled' => false]]);

        $this->assertFalse($container->getParameter("trassd_grounding_pages.$feature.enabled"));

        foreach (TrassdGroundingPagesBundle::FEATURE_SERVICES[$feature] as $serviceId) {
            $this->assertFalse($container->hasDefinition($serviceId), $serviceId);
        }
    }

    public static function featureProvider(): iterable
    {
        yield ['website'];
        yield ['breadcrumb'];
        yield ['author'];
    }

    public function testResolverIsRemovedWhenItsBundleIsMissing(): void
    {
        $container = $this->loadExtension([], ['ContaoCoreBundle' => ContaoCoreBundle::class]);

        foreach (TrassdGroundingPagesBundle::READER_RESOLVERS as $serviceId) {
            $this->assertFalse($container->hasDefinition($serviceId), $serviceId);
        }
    }

    /**
     * @param array<string, mixed>        $config
     * @param array<string, class-string> $bundles
     */
    private function loadExtension(array $config, array|null $bundles = null): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.bundles', $bundles ?? [
            'ContaoCoreBundle' => ContaoCoreBundle::class,
            'ContaoNewsBundle' => ContaoNewsBundle::class,
            'ContaoCalendarBundle' => ContaoCalendarBundle::class,
            'ContaoFaqBundle' => ContaoFaqBundle::class,
        ]);
        $container->setParameter('kernel.environment', 'test');
        $container->setParameter('kernel.build_dir', sys_get_temp_dir());
        $container->setParameter('kernel.debug', false);
        $container->setParameter('kernel.project_dir', sys_get_temp_dir());

        $extension = (new TrassdGroundingPagesBundle())->getContainerExtension();
        $this->assertNotNull($extension);
        $extension->load([$config], $container);

        return $container;
    }
}
