<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Infrastructure\Install;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Yaml\Yaml;
use Yiggle\Hive\Shared\Application\Queue\QueuedMessageInterface;
use Yiggle\Hive\Shared\Infrastructure\Console\HouseStyleQuestions;
use Yiggle\Hive\Shared\Infrastructure\Console\InstallCommand;
use Yiggle\Hive\Shared\Infrastructure\Console\InstallQuestions;
use Yiggle\Hive\Shared\Infrastructure\Install\HostAdminBuild;
use Yiggle\Hive\Shared\Infrastructure\Install\HostConfiguration;
use Yiggle\Hive\Shared\Infrastructure\Install\HostFiles;
use Yiggle\Hive\Shared\Infrastructure\Install\HostInstaller;
use Yiggle\Hive\Shared\Infrastructure\Install\HostMessenger;
use Yiggle\Hive\Shared\Infrastructure\Install\HostPackages;
use Yiggle\Hive\Shared\Infrastructure\Install\HostSetup;
use Yiggle\Hive\Shared\Infrastructure\Install\InstallChoices;
use Yiggle\Hive\Shared\Infrastructure\Install\SiteLooks;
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

    public function testWhatIsTickedComesWithWhatItNeeds(): void
    {
        $command = $this->command();
        $command->setInputs(['4', '', '', '', '', '', '', 'no']);
        self::assertSame(Command::SUCCESS, $command->execute([]), $command->getDisplay());

        self::assertSame([
            'catalog' => [
                'enabled' => true,
            ],
            'commerce' => [
                'enabled' => true,
            ],
            'shop' => [
                'enabled' => true,
            ],
        ], $this->written());
        self::assertStringContainsString('hive_cart_link()', $command->getDisplay());
    }

    public function testThePagesGetAddressesOfTheSite(): void
    {
        $command = $this->command();
        $command->setInputs(['4', '', '', '', '', '', '', '']);
        self::assertSame(Command::SUCCESS, $command->execute([]), $command->getDisplay());
        self::assertStringContainsString('pages such as /continue and /products', $command->getDisplay());
        $pages = $this->written()['pages'];
        self::assertIsArray($pages);
        self::assertSame([
            '*' => '/cart',
            'nl' => '/winkelwagen',
        ], $pages['cart']);
        self::assertArrayNotHasKey('door', $pages, 'Of a module that is not there.');

        new Filesystem()->remove($this->project . '/config');
        self::assertSame(Command::SUCCESS, $this->command()->execute([
            '--modules' => 'tickets',
            '--addresses' => true,
        ]));
        self::assertSame('/deur', $this->written()['pages']['door']['nl'] ?? null);
    }

    public function testItSetsUpTheRestWhenSomebodyWantsThat(): void
    {
        $console = <<<'PHP'
            <?php
            file_put_contents(__DIR__ . '/../ran.txt', basename(__FILE__) . ' ' . $argv[1] . "\n", FILE_APPEND);
            exit(is_file(__DIR__ . '/../broken') && $argv[1] === 'doctrine:migrations:migrate' ? 1 : 0);
            PHP;
        foreach (['console', 'websiteconsole', 'adminconsole'] as $name) {
            new Filesystem()->dumpFile($this->project . '/bin/' . $name, $console);
        }
        $command = $this->command();
        $command->setInputs(['1', '', '', '', '', 'no', 'yes']);
        self::assertSame(Command::SUCCESS, $command->execute([]), $command->getDisplay());
        self::assertSame(['console cache:clear', 'websiteconsole cache:clear', 'console doctrine:migrations:migrate', 'console messenger:setup-transports', 'adminconsole yiggle:hive:grant-rights'], file($this->project . '/ran.txt', \FILE_IGNORE_NEW_LINES));
        self::assertStringNotContainsString('Run bin/console doctrine:migrations:migrate', $command->getDisplay());

        // What fails says how to go on, and nothing after it runs.
        new Filesystem()->dumpFile($this->project . '/broken', '');
        new Filesystem()->remove($this->project . '/ran.txt');
        $command = $this->command();
        self::assertSame(Command::FAILURE, $command->execute([
            '--modules' => 'forms',
            '--setup' => true,
        ]));
        self::assertStringContainsString(', run: ', $command->getDisplay());
        self::assertStringNotContainsString('messenger', (string) file_get_contents($this->project . '/ran.txt'));
    }

    public function testASiteWithFormsOnlyNeedsNoFile(): void
    {
        $command = $this->command();
        $command->setInputs(['', '', '', '', '', 'no']);
        self::assertSame(Command::SUCCESS, $command->execute([]), $command->getDisplay());

        self::assertFileDoesNotExist($this->project . '/' . HostConfiguration::FILE);
    }

    public function testOrderPickingForAnotherShopNeedsNothingElse(): void
    {
        $command = $this->command();
        self::assertSame(Command::SUCCESS, $command->execute([
            '--modules' => 'picking',
        ]));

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

    public function testTheHouseStyleIsProposedFromTheFilesOfTheSite(): void
    {
        $files = new Filesystem();
        $files->dumpFile($this->project . '/assets/styles/app.css', ":root { --accent: #ff0000; --color-primary: #07a; }\n");
        $files->dumpFile($this->project . '/public/fonts/open-sans-regular.woff2', '');
        $files->dumpFile($this->project . '/public/fonts/open-sans-700.woff2', '');
        $files->dumpFile($this->project . '/public/images/logo.svg', '<svg/>');

        $command = $this->command();
        $command->setInputs(['1', '', 'round', '', '', 'no']);
        self::assertSame(Command::SUCCESS, $command->execute([]), $command->getDisplay());

        self::assertSame([
            'brand' => [
                'colors' => [
                    'primary' => '#0077aa',
                ],
                'fonts' => [
                    'open-sans' => [
                        'family' => 'Open Sans',
                        'regular' => '/fonts/open-sans-regular.woff2',
                        'bold' => '/fonts/open-sans-700.woff2',
                    ],
                ],
                'typography' => [
                    'body' => 'open-sans',
                    'heading' => 'open-sans',
                ],
                'radii' => [
                    'small' => 10,
                    'medium' => 20,
                    'large' => 24,
                ],
                'logo' => [
                    'path' => '/images/logo.svg',
                ],
            ],
        ], $this->written());
    }

    public function testAServiceComesWithItsPackageConfigurationAndRoutes(): void
    {
        $this->composerThat('mkdir(__DIR__ . "/vendor/" . strtok($argv[2], ":"), 0o777, true);');
        new Filesystem()->dumpFile($this->project . '/config/bundles.php', "<?php\n\nreturn [\n];\n");
        $command = $this->command();
        $command->setInputs(['4', '', '1', '', '', '', '', 'no']);
        self::assertSame(Command::SUCCESS, $command->execute([]), $command->getDisplay());
        self::assertStringContainsString('Who makes your shipping labels?', $command->getDisplay());

        self::assertSame([
            'key' => '%env(SENDCLOUD_KEY)%',
            'secret' => '%env(SENDCLOUD_SECRET)%',
        ], Yaml::parseFile($this->project . '/config/packages/hive_sendcloud.yaml')['hive_sendcloud']);
        self::assertSame('@HiveSendcloudBundle/config/routes.php', Yaml::parseFile($this->project . '/config/routes/hive_sendcloud.yaml')['hive_sendcloud']['resource']);
        self::assertStringContainsString("Yiggle\\HiveSendcloud\\HiveSendcloudBundle::class => ['all' => true],\n];", (string) file_get_contents($this->project . '/config/bundles.php'));
        self::assertStringContainsString("SENDCLOUD_KEY=\nSENDCLOUD_SECRET=\n", (string) file_get_contents($this->project . '/.env'));
    }

    public function testAServiceBringsWhatItWorksFor(): void
    {
        $this->composerThat('mkdir(__DIR__ . "/vendor/" . strtok($argv[2], ":"), 0o777, true);');
        $command = $this->command();
        self::assertSame(Command::SUCCESS, $command->execute([
            '--services' => 'stripe',
        ]), $command->getDisplay());

        self::assertTrue($this->written()['commerce']['enabled']);
        self::assertFileExists($this->project . '/config/packages/hive_stripe.yaml');
    }

    public function testAPackageThatDoesNotComeLeavesTheSiteAsItWas(): void
    {
        $this->composerThat('fwrite(STDERR, "Could not find it."); exit(2);');
        $command = $this->command();
        self::assertSame(Command::SUCCESS, $command->execute([
            '--modules' => 'shop',
            '--services' => 'sendcloud',
        ]));

        self::assertStringContainsString('Could not find it.', $command->getDisplay());
        self::assertTrue($this->written()['shop']['enabled']);
        self::assertFileDoesNotExist($this->project . '/config/packages/hive_sendcloud.yaml');
        self::assertFileDoesNotExist($this->project . '/.env');
    }

    public function testABridgeIsOneOfTheModules(): void
    {
        $command = $this->command();
        $command->execute([
            '--modules' => 'catalog,outside',
        ]);

        self::assertSame([
            'forms' => [
                'enabled' => false,
            ],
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
                '--modules' => 'shop,outside',
            ], 'do the same: choose one'],
            [[
                '--modules' => 'sylius',
            ], 'account, outside, not "sylius"'],
            [[
                '--services' => 'pigeons',
            ], '--services takes mollie, stripe, sendcloud, myparcel, dhl, not "pigeons"'],
            [[
                '--modules' => '',
            ], 'Choose at least one module'],
            [[
                '--modules' => 'forms',
                '--color' => 'blue',
            ], 'blue'],
            [[
                '--modules' => 'forms',
                '--logo' => '/logo.svg',
            ], 'There is no file public/logo.svg'],
        ] as [$options, $message]) {
            $command = $this->command();
            self::assertSame(Command::INVALID, $command->execute($options));
            self::assertStringContainsString($message, (string) preg_replace('/\s+/', ' ', $command->getDisplay()));
        }
        self::assertDirectoryDoesNotExist($this->project . '/config');
    }

    public function testRunAgainItAddsAModuleAndKeepsTheRest(): void
    {
        $this->command()->execute([
            '--modules' => 'catalog,forms',
            '--color' => '#0f766e',
        ]);
        $command = $this->command([
            'forms' => [
                'enabled' => true,
            ],
            'catalog' => [
                'enabled' => true,
            ],
            'brand' => [
                'colors' => [
                    'primary' => '#0f766e',
                ],
            ],
            'theme' => [
                'page_template' => 'base.html.twig',
            ],
        ] + self::OFF);
        $command->setInputs(['8', 'no']);
        self::assertSame(Command::SUCCESS, $command->execute([]), $command->getDisplay());

        self::assertSame(['catalog', 'brand', 'crm'], array_keys($this->written()));
        self::assertStringNotContainsString('Your house style', $command->getDisplay());
        self::assertStringContainsString('link-contacts', $command->getDisplay());
        self::assertStringNotContainsString('Catalogue > Setup', $command->getDisplay(), 'Nothing to do for what was there.');
        self::assertStringNotContainsString('page_template', $command->getDisplay(), 'It has the layout of the site.');
    }

    public function testAFileSomebodyEditedStays(): void
    {
        $own = "yiggle_hive:\n    catalog:\n        enabled: true\n";
        new Filesystem()->dumpFile($this->project . '/config/packages/hive.yaml', $own);

        $command = $this->command([
            'catalog' => [
                'enabled' => true,
            ],
        ] + self::OFF);
        $command->execute([
            '--modules' => 'catalog,commerce',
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
            '--modules' => 'commerce',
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
        $this->command()->execute([], [
            'interactive' => false,
        ]);
        [$messenger, $package, $app] = $written = $files();
        $this->command()->execute([], [
            'interactive' => false,
        ]);
        self::assertSame($written, $files());

        $config = Yaml::parse($messenger)['framework']['messenger'];
        self::assertSame(['failed', ['async', 'failed'], \count(HostMessenger::messages())], [$config['failure_transport'], array_keys($config['transports']), \count($config['routing'])]);
        self::assertStringContainsString("    \"dependencies\": {\n        \"react\": \"^17.0.0\",\n        \"@yiggle/hive-bundle\": \"file:", $package);
        self::assertSame("// Yours\nimport '@yiggle/hive-bundle';\n", $app);
    }

    public function testEveryMessageThatMustNotRunInTheRequestIsInstalled(): void
    {
        $sources = implode("\n", array_map(static fn (string $file): string => (string) file_get_contents($file), [...(glob(__DIR__ . '/../../../../../modules/*/config/services/*.php') ?: []), __DIR__ . '/../../../../../modules/commerce/src/Ordering/Infrastructure/Symfony/ConnectedOrdersPass.php']));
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

    private function composerThat(string $does): void
    {
        new Filesystem()->dumpFile($this->project . '/composer', '<?php ' . $does);
    }

    /**
     * @param array<string, mixed> $current
     */
    private function command(array $current = self::OFF): CommandTester
    {
        $configuration = new HostConfiguration($this->project, $current);
        $packages = new HostPackages($this->project, [\PHP_BINARY, $this->project . '/composer']);

        return new CommandTester(new InstallCommand(new HostFiles(new HostInstaller($this->project), $configuration, $this->messenger(), new HostAdminBuild($this->project), $packages), new HostSetup($this->project), new InstallQuestions(new InstallChoices([new OutsideShopChoice()]), new HouseStyleQuestions(new SiteLooks($this->project)), $configuration, $packages), $configuration));
    }

    /**
     * @return array<string, mixed>
     */
    private function written(): array
    {
        $config = Yaml::parseFile($this->project . '/' . HostConfiguration::FILE);

        return \is_array($config) ? $config['yiggle_hive'] : [];
    }
}
