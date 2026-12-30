<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Yiggle\Hive\Mate\ApiTools;
use Yiggle\Hive\Mate\Decisions;
use Yiggle\Hive\Mate\DecisionsTools;
use Yiggle\Hive\Mate\Docs;
use Yiggle\Hive\Mate\DocsTools;
use Yiggle\Hive\Mate\NamesInCode;
use Yiggle\Hive\Mate\ProjectConsole;
use Yiggle\Hive\Mate\ProjectTools;

/*
 * Services of Symfony AI Mate, not of the site: `extra.ai-mate` in composer.json names this file.
 */
return static function (ContainerConfigurator $container): void {
    $services = $container->services()
        ->defaults()
        ->autowire()
        ->autoconfigure()
        // Mate asks for a tool by its class, also when it runs in this repository itself.
        ->public();

    $services->set(ProjectConsole::class)
        ->arg('$projectDir', '%mate.root_dir%');

    $services->set(ProjectTools::class);

    $services->set(Docs::class)
        ->arg('$directory', \dirname(__DIR__) . '/docs');

    $services->set(DocsTools::class);

    $services->set(ApiTools::class)
        ->arg('$modulesDir', \dirname(__DIR__) . '/modules');

    // Of the project Mate runs in: a site can write its decisions this way too.
    $services->set(NamesInCode::class)
        ->arg('$projectDir', '%mate.root_dir%');

    $services->set(Decisions::class)
        ->arg('$directory', '%mate.root_dir%/docs/adr');

    $services->set(DecisionsTools::class);
};
