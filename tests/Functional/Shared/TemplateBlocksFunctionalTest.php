<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shared;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;
use Yiggle\Hive\Shared\Infrastructure\Template\BundleTemplates;
use Yiggle\Hive\Shared\Infrastructure\Template\TemplateOverride;
use Yiggle\Hive\Shared\Infrastructure\Template\TemplateSource;
use Yiggle\Hive\Tests\Kernel\AccountTestKernel;
use Yiggle\Hive\Tests\Support\Packages\Packages;

/**
 * The blocks are a contract with every site that overrides one.
 */
final class TemplateBlocksFunctionalTest extends KernelTestCase
{
    private const string FIXTURE = __DIR__ . '/../../Fixtures/template-blocks.json';

    /**
     * Glue without anything of its own to change: a wrapper around one part, a stream, or no longer drawn.
     */
    private const array WITHOUT_BLOCKS = [
        'catalog/_seo.html.twig',
        'pricing/flow/_receipt.html.twig',
        'pricing/flow/_receipt_mobile.html.twig',
        'pricing/streams/receipt/update.stream.html.twig',
        'submission/flow/HiveForm.html.twig',
        'submission/flow/_summary_details.html.twig',
        'submission/flow/_widget.html.twig',
        'submission/flow/_widget_inner.html.twig',
        'submission/flow/captcha/_turnstile.html.twig',
    ];

    #[\Override]
    protected static function getKernelClass(): string
    {
        return AccountTestKernel::class;
    }

    public function testNoBlockDisappears(): void
    {
        $blocks = [];
        foreach (new BundleTemplates(Packages::in('templates'))->names() as $name) {
            $names = array_keys(self::original($name)->blocks);
            if ($names !== []) {
                $blocks[$name] = $names;
            }
        }
        if (getenv('UPDATE_SNAPSHOTS') === '1') {
            file_put_contents(self::FIXTURE, json_encode($blocks, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR) . "\n");
        }

        self::assertSame(json_decode((string) file_get_contents(self::FIXTURE), true, flags: \JSON_THROW_ON_ERROR), $blocks, 'A site may override it: renaming or removing one needs a step in UPGRADE.md. Run with UPDATE_SNAPSHOTS=1.');
    }

    public function testEveryTemplateOfTheWebsiteHasBlocks(): void
    {
        $without = array_values(array_filter(
            new BundleTemplates(Packages::in('templates'))->names(),
            static fn (string $name): bool => str_ends_with($name, '.html.twig') && preg_match('~^(catalog|payment|pricing|shop|submission/flow)/(?!mail/)~', $name) === 1 && self::original($name)->blocks === [],
        ));

        self::assertSame(self::WITHOUT_BLOCKS, $without, 'Give what a site may want to change a block.');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function overridable(): iterable
    {
        foreach (new BundleTemplates(Packages::in('templates'))->names() as $name) {
            if (self::original($name)->blocks !== []) {
                yield $name => [$name];
            }
        }
    }

    #[DataProvider('overridable')]
    public function testAnOverrideOfEachBlockCompiles(string $name): void
    {
        $original = self::original($name);
        $twig = self::getContainer()->get('twig');
        self::assertInstanceOf(Environment::class, $twig);
        $overrides = [];
        foreach (array_keys($original->blocks) as $block) {
            $overrides['override/' . $block . '/' . $name] = TemplateOverride::start($name, $original, false)->withBlock($block, $original)->source->code;
        }
        $twig->setLoader(new ChainLoader([new ArrayLoader($overrides), $twig->getLoader()]));

        foreach (array_keys($original->blocks) as $block) {
            self::assertTrue($twig->load('override/' . $block . '/' . $name)->hasBlock($block), $block);
        }
    }

    private static function original(string $name): TemplateSource
    {
        return new BundleTemplates(Packages::in('templates'))->find($name) ?? throw new \LogicException($name);
    }
}
