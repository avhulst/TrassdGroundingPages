<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return static function (ContainerConfigurator $container): void {
    $services = $container->services()
        ->defaults()
        ->autowire()
        ->autoconfigure();

    $services->load('Trassd\\Contao\\GroundingPages\\', '../src/')
        ->exclude([
            '../src/{ContaoManager,Enum,Model,Dto}',
            '../src/SchemaEssentials/Website/PublisherType.php',
            '../src/Reference/{EntityIdentity.php,ConformanceResult.php,SameAsViolation.php}',
        ]);
};
