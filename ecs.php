<?php

declare(strict_types=1);

use PhpCsFixer\Fixer\Import\OrderedImportsFixer;
use PhpCsFixer\Fixer\Strict\DeclareStrictTypesFixer;
use PhpCsFixer\Fixer\Strict\StrictComparisonFixer;
use PhpCsFixer\Fixer\Strict\StrictParamFixer;
use PhpCsFixer\Fixer\Whitespace\MethodChainingIndentationFixer;
use Symplify\CodingStandard\Fixer\Spacing\SpaceAfterCommaHereNowDocFixer;
use Symplify\EasyCodingStandard\Config\ECSConfig;
use Symplify\EasyCodingStandard\ValueObject\Set\SetList;

return ECSConfig::configure()
    ->withPaths([
        __DIR__ . '/tests',
        __DIR__ . '/modules',
        __DIR__ . '/mate',
        __DIR__ . '/packages',
    ])
    ->withSets([
        SetList::PSR_12,
        SetList::CLEAN_CODE,
        SetList::COMMON,
    ])
    // The strict set ECS 12 shipped.
    ->withRules([
        StrictComparisonFixer::class,
        StrictParamFixer::class,
        DeclareStrictTypesFixer::class,
    ])
    ->withConfiguredRule(OrderedImportsFixer::class, [
        'imports_order' => ['class', 'function', 'const'],
        'sort_algorithm' => 'alpha',
    ])
    ->withSkip([
        __DIR__ . '/var',
        __DIR__ . '/vendor',
        MethodChainingIndentationFixer::class => [
            // Configuration trees are laid out by ConfigTreeStyleTest, so their indentation shows what is in what.
            __DIR__ . '/modules/*/config/definition/*',
            __DIR__ . '/modules/core/src/Shared/Infrastructure/Symfony/DependencyInjection/Configuration/*',
            __DIR__ . '/modules/core/src/YiggleHiveBundle.php',
            __DIR__ . '/packages/*/src/*Bundle.php',
        ],
        // Moves the comma after a heredoc argument of an attribute onto a line of its own.
        SpaceAfterCommaHereNowDocFixer::class,
    ]);
