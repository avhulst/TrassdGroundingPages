<?php

declare(strict_types=1);

namespace Trassd\Contao\GroundingPages;

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use Trassd\Contao\GroundingPages\SchemaEssentials\Author\AuthorPersonFactory;
use Trassd\Contao\GroundingPages\SchemaEssentials\Author\AuthorProfilePageContributor;
use Trassd\Contao\GroundingPages\SchemaEssentials\Breadcrumb\EventReaderItemResolver;
use Trassd\Contao\GroundingPages\SchemaEssentials\Breadcrumb\FaqReaderItemResolver;
use Trassd\Contao\GroundingPages\SchemaEssentials\Breadcrumb\NewsReaderItemResolver;
use Trassd\Contao\GroundingPages\SchemaEssentials\EventListener\AuthorPageUniqueListener;
use Trassd\Contao\GroundingPages\SchemaEssentials\EventListener\BreadcrumbListener;
use Trassd\Contao\GroundingPages\SchemaEssentials\EventListener\NewsAuthorSchemaListener;
use Trassd\Contao\GroundingPages\SchemaEssentials\Website\LogoResolver;
use Trassd\Contao\GroundingPages\SchemaEssentials\Website\StartPageMatcher;
use Trassd\Contao\GroundingPages\SchemaEssentials\Website\WebsiteSchemaBuilder;
use Trassd\Contao\GroundingPages\SchemaEssentials\Website\WebsiteSchemaContributor;

class TrassdGroundingPagesBundle extends AbstractBundle
{
    /**
     * Services der seitenweiten schema.org-Bausteine, die mit dem jeweiligen Schalter
     * entfernt werden.
     *
     * @phpstan-var array<string, list<class-string>>
     */
    public const FEATURE_SERVICES = [
        'website' => [
            WebsiteSchemaContributor::class,
            WebsiteSchemaBuilder::class,
            StartPageMatcher::class,
            LogoResolver::class,
        ],
        'breadcrumb' => [
            NewsReaderItemResolver::class,
            EventReaderItemResolver::class,
            FaqReaderItemResolver::class,
            BreadcrumbListener::class,
        ],
        'author' => [
            AuthorPageUniqueListener::class,
            AuthorPersonFactory::class,
            NewsAuthorSchemaListener::class,
            AuthorProfilePageContributor::class,
        ],
    ];

    /**
     * Breadcrumb-Resolver, die nur mit ihrem Contao-Bundle registriert bleiben.
     *
     * @phpstan-var array<string, class-string>
     */
    public const READER_RESOLVERS = [
        'ContaoNewsBundle' => NewsReaderItemResolver::class,
        'ContaoCalendarBundle' => EventReaderItemResolver::class,
        'ContaoFaqBundle' => FaqReaderItemResolver::class,
    ];

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
            ->arrayNode('website')->canBeDisabled()->end()
            ->arrayNode('breadcrumb')->canBeDisabled()->end()
            ->arrayNode('author')->canBeDisabled()->end()
            ->end()
        ;
    }

    /**
     * @param array<string, array{enabled: bool}> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->import('../config/services.php');

        foreach (self::FEATURE_SERVICES as $feature => $serviceIds) {
            $builder->setParameter("trassd_grounding_pages.$feature.enabled", $config[$feature]['enabled']);

            if ($config[$feature]['enabled']) {
                continue;
            }

            foreach ($serviceIds as $serviceId) {
                $builder->removeDefinition($serviceId);
            }
        }

        $bundles = $builder->getParameter('kernel.bundles');

        foreach (self::READER_RESOLVERS as $bundleName => $serviceId) {
            if (!\is_array($bundles) || !isset($bundles[$bundleName])) {
                $builder->removeDefinition($serviceId);
            }
        }
    }
}
