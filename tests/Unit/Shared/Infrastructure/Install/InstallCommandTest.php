<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Infrastructure\Install;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Yaml\Yaml;
use Yiggle\Hive\Shared\Infrastructure\Console\InstallCommand;
use Yiggle\Hive\Shared\Infrastructure\Console\InstallQuestions;
use Yiggle\Hive\Shared\Infrastructure\Install\HostConfiguration;
use Yiggle\Hive\Shared\Infrastructure\Install\HostInstaller;
use Yiggle\Hive\Shared\Infrastructure\Install\InstallChoices;
use Yiggle\Hive\Tests\Support\Bridge\OutsideShopChoice;

final class InstallCommandTest extends TestCase
{
    private const array OFF = [
        'commerce' => [
            'enabled' => false,
        ],
        'catalog' => [
            'enabled' => false,
            'count_stock' => true,
        ],
        'shop' => [
            'enabled' => false,
        ],
    ];

    private string $project;

    #[\Override]
    protected function setUp(): void
    {
        $this->project = sys_get_temp_dir() . '/hive-install-' . bin2hex(random_bytes(4));
        new Filesystem()->mkdir($this->project);
    }

    #[\Override]
    protected function tearDown(): void
    {
        new Filesystem()->remove($this->project);
    }

    public function testTheAnswersBecomeTheConfiguration(): void
    {
        $command = $this->command();
        $command->setInputs(['own', 'own']);
        self::assertSame(Command::SUCCESS, $command->execute([]));

        self::assertSame([
            'commerce' => [
                'enabled' => true,
            ],
            'catalog' => [
                'enabled' => true,
            ],
            'shop' => [
                'enabled' => true,
            ],
        ], $this->written(), 'A shop takes payments, so that is not asked.');
        self::assertStringContainsString('hive_cart_link()', $command->getDisplay());
    }

    public function testASiteWithFormsOnlyNeedsNoFile(): void
    {
        $command = $this->command();
        $command->setInputs(['none', 'no']);
        self::assertSame(Command::SUCCESS, $command->execute([]));

        self::assertStringNotContainsString('What do you sell them with?', $command->getDisplay());
        self::assertFileDoesNotExist($this->project . '/' . HostConfiguration::FILE);
    }

    public function testABridgeIsOneOfTheAnswers(): void
    {
        $command = $this->command();
        $command->execute([
            '--pim' => 'own',
            '--shop' => 'outside',
        ]);

        self::assertSame([
            'catalog' => [
                'enabled' => true,
                'count_stock' => false,
            ],
        ], $this->written());
        self::assertStringContainsString('OUTSIDE_SHOP_URL', $command->getDisplay());
    }

    public function testWhatDoesNotGoTogetherIsRefusedBeforeAnythingIsWritten(): void
    {
        foreach ([
            [[
                '--shop' => 'own',
            ], 'choose where you keep your products'],
            [[
                '--pim' => 'own',
                '--shop' => 'own',
            ], 'add --payments'],
            [[
                '--shop' => 'sylius',
            ], '--shop takes none, own, outside, not "sylius"'],
        ] as [$options, $message]) {
            $command = $this->command();
            self::assertSame(Command::INVALID, $command->execute($options));
            self::assertStringContainsString($message, (string) preg_replace('/\s+/', ' ', $command->getDisplay()));
        }
        self::assertDirectoryDoesNotExist($this->project . '/config');
    }

    public function testAFileOfTheSiteStaysAndItIsAskedNothing(): void
    {
        $own = "yiggle_hive:\n    catalog:\n        enabled: true\n";
        new Filesystem()->dumpFile($this->project . '/config/packages/hive.yaml', $own);

        $command = $this->command();
        self::assertSame(Command::SUCCESS, $command->execute([]));
        self::assertStringNotContainsString('?', $command->getDisplay());

        $command = $this->command([
            'catalog' => [
                'enabled' => true,
            ],
        ] + self::OFF);
        $command->execute([
            '--pim' => 'own',
            '--payments' => true,
        ]);
        self::assertStringContainsString('config/packages/hive.yaml is yours', $command->getDisplay());
        self::assertStringContainsString("yiggle_hive:\n    commerce:\n        enabled: true\n", $command->getDisplay());
        self::assertSame($own, file_get_contents($this->project . '/config/packages/hive.yaml'));
    }

    /**
     * @param array<string, mixed> $current
     */
    private function command(array $current = self::OFF): CommandTester
    {
        return new CommandTester(new InstallCommand(new HostInstaller($this->project), new HostConfiguration($this->project, $current), new InstallQuestions(new InstallChoices([new OutsideShopChoice()]))));
    }

    private function written(): mixed
    {
        $config = Yaml::parseFile($this->project . '/' . HostConfiguration::FILE);

        return \is_array($config) ? $config['yiggle_hive'] : null;
    }
}
