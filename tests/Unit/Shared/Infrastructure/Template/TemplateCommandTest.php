<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Infrastructure\Template;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\CheckStatus;
use Yiggle\Hive\Shared\Infrastructure\Check\TemplateOverridesCheck;
use Yiggle\Hive\Shared\Infrastructure\Console\TemplateCommand;
use Yiggle\Hive\Shared\Infrastructure\Template\BundleTemplates;
use Yiggle\Hive\Shared\Infrastructure\Template\SiteTemplates;

final class TemplateCommandTest extends TestCase
{
    private const string CARD = "{% trans_default_domain 'shop' %}\n<a>{% block card_name %}{{ name }}{% endblock %}{% block card_badge %}{{ _self.badge() }}{% endblock %}</a>";

    private string $root;

    private CommandTester $command;

    private TemplateOverridesCheck $check;

    #[\Override]
    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/hive-templates-' . bin2hex(random_bytes(4));
        $this->original('catalog/_card.html.twig', self::CARD);
        $this->original('plain.html.twig', '<p>plain</p>');
        $originals = new BundleTemplates([$this->root . '/bundle']);
        $site = new SiteTemplates($this->root . '/site/templates', $this->root . '/site');
        $this->command = new CommandTester(new TemplateCommand($originals, $site));
        $this->check = new TemplateOverridesCheck($originals, $site);
    }

    #[\Override]
    protected function tearDown(): void
    {
        new Filesystem()->remove($this->root);
    }

    public function testAnOverrideHoldsOnlyTheChosenBlocksAndTakesMoreLater(): void
    {
        self::assertSame(0, $this->execute('catalog/_card', '--block', 'card_name'));
        self::assertStringContainsString('templates/bundles/YiggleHiveBundle/catalog/_card.html.twig', $this->command->getDisplay());
        $first = $this->override('catalog/_card.html.twig');
        self::assertStringContainsString("{% extends '@!YiggleHive/catalog/_card.html.twig' %}\n{% trans_default_domain 'shop' %}\n\n{% block card_name %}{{ name }}{% endblock %}\n", $first);
        self::assertStringNotContainsString('<a>', $first);

        $this->write('catalog/_card.html.twig', str_replace('{{ name }}', '<b>{{ name }}</b>', $first));
        self::assertSame(0, $this->execute('catalog/_card.html.twig', '--block', 'card_name', '--block', 'card_badge'));
        $both = $this->override('catalog/_card.html.twig');
        self::assertStringContainsString('<b>{{ name }}</b>', $both, 'What the site changed stays.');
        self::assertStringContainsString("{% block card_badge %}{% import '@!YiggleHive/catalog/_card.html.twig' as original %}{{ original.badge() }}{% endblock %}", $both);
        self::assertSame(1, substr_count($both, 'block card_name'));
    }

    public function testTheCheckNamesTheBlockWhoseOriginalChangedUntilItIsAccepted(): void
    {
        $this->execute('catalog/_card', '--block', 'card_name');
        self::assertSame(CheckStatus::Ok, $this->outcome()->status);

        $this->original('catalog/_card.html.twig', str_replace('</a>', '</a><hr>', self::CARD));
        self::assertSame(CheckStatus::Ok, $this->outcome()->status, 'What changed is not in the override.');

        $this->original('catalog/_card.html.twig', str_replace('{{ name }}', '<h3>{{ name }}</h3>', self::CARD));
        self::assertSame(CheckStatus::Warning, $this->outcome()->status);
        self::assertStringContainsString('(card_name)', $this->outcome()->message);

        self::assertSame(0, $this->execute('catalog/_card', '--accept'));
        self::assertSame(CheckStatus::Ok, $this->outcome()->status);
    }

    public function testTheCheckNamesOverridesThatDoNothing(): void
    {
        $this->write('gone.html.twig', 'x');
        self::assertStringContainsString('"gone.html.twig" replaces nothing', $this->outcome()->message);
        new Filesystem()->remove($this->root . '/site');

        $this->write('catalog/_card.html.twig', "{% extends '@!YiggleHive/catalog/_card.html.twig' %}{% block card_title %}{% endblock %}");
        self::assertStringContainsString('card_title', $this->outcome()->message);
    }

    public function testATemplateWithoutBlocksIsCopiedAndNeverOverwritten(): void
    {
        self::assertSame(0, $this->execute('plain'));
        self::assertStringEndsWith("\n<p>plain</p>", $this->override('plain.html.twig'));
        self::assertSame(1, $this->execute('plain'));
        self::assertSame(1, $this->execute('catalog/_card', '--block', 'nothing'));
        self::assertSame(1, $this->execute('unknown'));

        self::assertSame(0, $this->execute('card'));
        self::assertStringContainsString('card_name, card_badge', $this->command->getDisplay());
    }

    private function execute(string $name, string ...$options): int
    {
        $flags = [];
        $blocks = [];
        while ($options !== []) {
            $option = (string) array_shift($options);
            if ($option === '--block') {
                $blocks[] = (string) array_shift($options);
            } else {
                $flags[$option] = true;
            }
        }

        return $this->command->execute([
            'name' => $name,
            '--block' => $blocks,
            ...$flags,
        ], [
            'interactive' => false,
        ]);
    }

    private function outcome(): CheckResult
    {
        return $this->check->check()[0];
    }

    private function original(string $name, string $code): void
    {
        new Filesystem()->dumpFile($this->root . '/bundle/' . $name, $code);
    }

    private function write(string $name, string $code): void
    {
        new Filesystem()->dumpFile($this->root . '/site/templates/bundles/YiggleHiveBundle/' . $name, $code);
    }

    private function override(string $name): string
    {
        return (string) file_get_contents($this->root . '/site/templates/bundles/YiggleHiveBundle/' . $name);
    }
}
