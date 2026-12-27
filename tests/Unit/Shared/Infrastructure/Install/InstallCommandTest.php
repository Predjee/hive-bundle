<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Infrastructure\Install;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Yaml\Yaml;
use Yiggle\Hive\Shared\Application\Queue\QueuedMessageInterface;
use Yiggle\Hive\Shared\Infrastructure\Console\InstallCommand;
use Yiggle\Hive\Shared\Infrastructure\Console\InstallQuestions;
use Yiggle\Hive\Shared\Infrastructure\Install\HostAdminBuild;
use Yiggle\Hive\Shared\Infrastructure\Install\HostConfiguration;
use Yiggle\Hive\Shared\Infrastructure\Install\HostInstaller;
use Yiggle\Hive\Shared\Infrastructure\Install\HostMessenger;
use Yiggle\Hive\Shared\Infrastructure\Install\HostPackages;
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
        $command->setInputs(['none', 'none', 'no']);
        self::assertSame(Command::SUCCESS, $command->execute([]));

        self::assertStringNotContainsString('What do you sell them with?', $command->getDisplay());
        self::assertFileDoesNotExist($this->project . '/' . HostConfiguration::FILE);
    }

    public function testAWarehouseForAnotherShopNeedsNothingElse(): void
    {
        $command = $this->command();
        $command->setInputs(['none', 'picking', 'no']);
        self::assertSame(Command::SUCCESS, $command->execute([]));

        self::assertSame([
            'forms' => [
                'enabled' => false,
            ],
            'picking' => [
                'enabled' => true,
            ],
        ], $this->written());
        self::assertStringContainsString('yiggle/hive-woocommerce', $command->getDisplay());
    }

    public function testAShopWithAWarehouseTakesPayments(): void
    {
        $command = $this->command();
        $command->setInputs(['own', 'own', 'picking']);
        self::assertSame(Command::SUCCESS, $command->execute([]));

        self::assertSame(['commerce', 'catalog', 'shop', 'picking'], array_keys($this->written()));
    }

    public function testAWarehouseWithPlacesNeedsTheCatalogue(): void
    {
        $command = $this->command();
        $command->setInputs(['own', 'none', 'places', 'no']);
        self::assertSame(Command::SUCCESS, $command->execute([]));
        self::assertSame(['forms', 'catalog', 'picking', 'warehouse'], array_keys($this->written()));

        $command = $this->command();
        self::assertSame(Command::INVALID, $command->execute([
            '--warehouse' => 'places',
        ]));
        self::assertStringContainsString('--pim', $command->getDisplay());
    }

    public function testASiteThatOnlyShowsItsCatalogueHasNoForms(): void
    {
        $command = $this->command();
        $command->setInputs(['own', 'none', 'none', 'no']);
        self::assertSame(Command::SUCCESS, $command->execute([]));

        self::assertSame([
            'forms' => [
                'enabled' => false,
            ],
            'catalog' => [
                'enabled' => true,
            ],
        ], $this->written());
        self::assertStringNotContainsString('take payments', $command->getDisplay());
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
                '--no-forms' => true,
                '--crm' => 'own',
            ], 'leave out --no-forms'],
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

    public function testFilesSymfonyGeneratesAreNoConfigurationOfTheSite(): void
    {
        new Filesystem()->dumpFile($this->project . '/config/schema.json', '{"properties": {"yiggle_hive": {}}}');
        new Filesystem()->dumpFile($this->project . '/config/reference.php', "<?php\n// 'yiggle_hive'\n");

        $this->command()->execute([
            '--payments' => true,
        ]);
        self::assertSame([
            'commerce' => [
                'enabled' => true,
            ],
        ], $this->written());
    }

    public function testMessagesGoToTheQueueAndTheAdminIntoTheBuildOnce(): void
    {
        new Filesystem()->dumpFile($this->project . '/assets/admin/package.json', "{\n    \"dependencies\": {\n        \"react\": \"^17.0.0\"\n    }\n}\n");
        new Filesystem()->dumpFile($this->project . '/assets/admin/app.js', "// Yours\n");
        $files = fn (): array => array_map(fn (string $file): string => (string) file_get_contents($this->project . '/' . $file), [HostMessenger::FILE, HostAdminBuild::PACKAGE_FILE, HostAdminBuild::APP_FILE]);
        $this->command()->execute([]);
        [$messenger, $package, $app] = $written = $files();
        $this->command()->execute([]);
        self::assertSame($written, $files());

        $config = Yaml::parse($messenger)['framework']['messenger'];
        self::assertSame(['failed', ['async', 'failed'], \count(HostMessenger::messages())], [$config['failure_transport'], array_keys($config['transports']), \count($config['routing'])]);
        self::assertStringContainsString("    \"dependencies\": {\n        \"react\": \"^17.0.0\",\n        \"@yiggle/hive-bundle\": \"file:", $package);
        self::assertSame("// Yours\nimport '@yiggle/hive-bundle';\n", $app);
    }

    public function testEveryMessageThatMustNotRunInTheRequestIsInstalled(): void
    {
        $sources = implode("\n", array_map(static fn (string $file): string => (string) file_get_contents($file), [...(glob(__DIR__ . '/../../../../../packages/*/config/services/*.php') ?: []), __DIR__ . '/../../../../../packages/hive-commerce/src/Ordering/Infrastructure/Symfony/ConnectedOrdersPass.php']));
        preg_match_all('/addQueuedMessages\(\$\w+, ([^)]+)\)/', $sources, $calls);
        preg_match_all('/(\w+)::class/', implode(' ', $calls[1]), $queued);
        $installed = array_map(static fn (string $message): string => substr($message, (int) strrpos($message, '\\') + 1), HostMessenger::messages());

        self::assertEqualsCanonicalizing($queued[1], $installed);
        foreach (HostMessenger::messages() as $message) {
            self::assertContains(QueuedMessageInterface::class, class_implements($message) ?: [], $message . ' has to say what it does.');
        }
    }

    public function testWhatTheSiteRoutesItselfStays(): void
    {
        $own = HostMessenger::messages()[0];
        $this->messenger([
            $own => ['async'],
        ], ['async', 'failed'])->install();
        $config = Yaml::parseFile($this->project . '/' . HostMessenger::FILE)['framework']['messenger'];
        self::assertSame(['routing'], array_keys($config));
        self::assertArrayNotHasKey($own, $config['routing']);
    }

    /**
     * @param array<string, mixed> $routing
     * @param list<string> $transports
     */
    private function messenger(array $routing = [], array $transports = []): HostMessenger
    {
        return new HostMessenger($this->project, $routing, $transports, 'async', 'failed');
    }

    /**
     * @param array<string, mixed> $current
     */
    private function command(array $current = self::OFF): CommandTester
    {
        return new CommandTester(new InstallCommand(new HostPackages($this->project), new HostInstaller($this->project), new HostConfiguration($this->project, $current), $this->messenger(), new HostAdminBuild($this->project), new InstallQuestions(new InstallChoices([new OutsideShopChoice()]))));
    }

    private function written(): mixed
    {
        $config = Yaml::parseFile($this->project . '/' . HostConfiguration::FILE);

        return \is_array($config) ? $config['yiggle_hive'] : null;
    }
}
