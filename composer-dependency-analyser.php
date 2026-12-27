<?php

declare(strict_types=1);

use ShipMonk\ComposerDependencyAnalyser\Config\Configuration;
use ShipMonk\ComposerDependencyAnalyser\Config\ErrorType;

$config = new Configuration();

return $config
    // Service and prepend config wire production classes (flysystem adapter, html sanitizer, ...), and migrations run in the host.
    ->addPathsToScan([...glob(__DIR__ . '/packages/*/config') ?: [], ...glob(__DIR__ . '/packages/*/migrations') ?: []], isDev: false)
    ->addPathsToExclude(glob(__DIR__ . '/packages/*/config/skeleton') ?: [])

    // Optional integrations: guarded by class_exists()/interface_exists() and listed under "suggest".
    ->ignoreErrorsOnPackages([
        'bacon/bacon-qr-code',
        'dompdf/dompdf',
        'mollie/mollie-api-php',
        'symfony/maker-bundle',
        'symfony/scheduler',
        'symfony/ux-twig-component',
    ], [ErrorType::DEV_DEPENDENCY_IN_PROD])

    // Optional, guarded by class_exists() and listed under "suggest": the bundle maps its assets only when the host uses AssetMapper.
    ->ignoreUnknownClasses([\Symfony\Component\AssetMapper\AssetMapper::class])
    // Optional, guarded by class_exists(\ZipArchive::class) and listed under "suggest": only the XLSX export needs it.
    ->ignoreErrorsOnExtension('ext-zip', [ErrorType::SHADOW_DEPENDENCY])

    // Declared inside the no-dev smoke script, which runs without the autoload-dev class map.
    ->ignoreUnknownClasses(['NoDevSmokeKernel'])

    // Loaded by doctrine/migrations from the migrations path, not by the Composer autoloader.
    ->ignoreUnknownClassesRegex('~^Yiggle\\\\(FormWizardBundle|Hive)\\\\(Migrations|Tables)\\\\~')

    // Renders the bundle templates (Twig paths, form themes); no PHP symbol of its own is referenced.
    ->ignoreErrorsOnPackage('symfony/twig-bundle', [ErrorType::PROD_DEPENDENCY_ONLY_IN_DEV])

    // Used at runtime without a PHP symbol reference in the bundle.
    ->ignoreErrorsOnPackages([
        // Its own packages, scanned where they are developed.
        ...array_map(static fn (string $slices): string => 'yiggle/' . basename(dirname($slices, 2)), glob(__DIR__ . '/packages/*/src/Slice') ?: []),
        // Only PHP 8.4 takes array_first() and array_last() from it.
        ...\PHP_VERSION_ID >= 80500 ? ['symfony/polyfill-php85'] : [],
        // Registers the bundle's Stimulus controllers (data-controller in templates).
        'symfony/stimulus-bundle',
        // CSRF protection of the wizard forms.
        'symfony/security-csrf',
        // Property-info type extraction for the serializer (typed arrays in field definitions).
        'phpdocumentor/type-resolver',
        'phpstan/phpdoc-parser',
    ], [ErrorType::UNUSED_DEPENDENCY])
    // The PHPStan rule of the security guardrails uses the parser that phpstan/phpstan ships in its phar.
    ->ignoreErrorsOnPackageAndPath('nikic/php-parser', __DIR__ . '/tests/Support/PHPStan', [ErrorType::SHADOW_DEPENDENCY])
    // The MySQL test kernel only boots when HIVE_TEST_MYSQL_URL is set (CI); other test runs skip it, so no install needs it.
    ->ignoreErrorsOnExtensionAndPath('ext-pdo_mysql', __DIR__ . '/tests/Kernel/MySqlTestKernel.php', [ErrorType::SHADOW_DEPENDENCY]);
