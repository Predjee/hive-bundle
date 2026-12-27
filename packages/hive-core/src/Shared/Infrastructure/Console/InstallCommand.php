<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Console;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\CheckStatus;
use Yiggle\Hive\Shared\Domain\Brand\BrandFont;
use Yiggle\Hive\Shared\Domain\Brand\InvalidBrand;
use Yiggle\Hive\Shared\Infrastructure\Install\HostFiles;
use Yiggle\Hive\Shared\Infrastructure\Install\HostPackages;
use Yiggle\Hive\Shared\Infrastructure\Install\HostSetup;
use Yiggle\Hive\Shared\Infrastructure\Install\HouseStyleAnswers;
use Yiggle\Hive\Shared\Infrastructure\Install\InstallPlan;
use Yiggle\Hive\Shared\Infrastructure\Install\Module;

/**
 * @internal
 */
#[AsCommand(
    name: self::NAME,
    description: 'Choose what the site uses and connect the bundle: routes, controllers, queue and admin.',
    help: <<<'HELP'
        Shows the modules to tick, gets their packages and writes your choice and house style to
        <info>config/packages/yiggle_hive.yaml</info>. Writes <info>config/routes/yiggle_hive.yaml</info> unless the routes
        are already imported, registers the bundle's Stimulus controllers in <info>assets/controllers.json</info>, sends its background
        messages to the queue in <info>config/packages/yiggle_hive_messenger.yaml</info> and adds its admin to <info>assets/admin</info>.

        Run it again to add a module. It never overwrites what you changed, and reports what it did. It asks nothing when you
        answer on the command line; what a module needs comes along:

          <info>php %command.full_name% --modules=shop,account --color=#0f766e</info>
        HELP,
)]
final class InstallCommand extends Command
{
    public const string NAME = 'yiggle:hive:install';

    /**
     * Also lets it do what is left: caches, tables, queue, rights and the admin build.
     */
    public const string SETUP = 'setup';

    public function __construct(
        private readonly HostPackages $packages,
        private readonly HostFiles $files,
        private readonly HostSetup $setup,
        private readonly InstallQuestions $questions,
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function configure(): void
    {
        $this->addOption(InstallQuestions::MODULES, null, InputOption::VALUE_REQUIRED, implode(', ', array_column(Module::cases(), 'value')) . ', or what a bridge adds; a comma between them');
        $this->addOption(self::SETUP, null, InputOption::VALUE_NONE, 'Also clear the caches, make the tables and the queue, give editors their rights and build the admin');
        $this->addOption(HouseStyleAnswers::COLOR, null, InputOption::VALUE_REQUIRED, 'The main colour of the house style, such as #0f766e');
        $this->addOption(HouseStyleAnswers::CORNERS, null, InputOption::VALUE_REQUIRED, implode(', ', array_keys(HouseStyleAnswers::CORNER_PIXELS)));
        $this->addOption(HouseStyleAnswers::FONT, null, InputOption::VALUE_REQUIRED, implode(', ', array_keys(BrandFont::builtIn())) . ', or one in public/fonts');
        $this->addOption(HouseStyleAnswers::LOGO, null, InputOption::VALUE_REQUIRED, 'A file in public, such as /images/logo.svg');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->writeln(['', '<fg=gray>YIGGLE HIVE — INSTALLER</>', '<options=bold>Welcome to Yiggle Hive</>', '']);
        try {
            [$plan, $sets] = $this->answers($input, $output, $io);
        } catch (\InvalidArgumentException|\RuntimeException|InvalidBrand $wrong) {
            $io->error($wrong->getMessage());

            return Command::INVALID;
        }
        if ($plan !== null && $plan->missingPackages() !== []) {
            return $this->withNewPackages($plan, $sets, $io);
        }
        $results = $this->files->connect($plan);
        array_walk($results, static fn (CheckResult $result) => $io->writeln(self::line($result)));
        $isFine = ! array_any($results, static fn (CheckResult $result): bool => $result->status === CheckStatus::Error);
        $isSetUp = $sets && $isFine && $this->setup->run(static fn (CheckResult $result) => $io->writeln(self::line($result)));
        $io->section('Next steps');
        $io->listing(self::nextSteps($plan, $isSetUp));

        return $isFine && $isSetUp === $sets ? Command::SUCCESS : Command::FAILURE;
    }

    /**
     * @throws \InvalidArgumentException
     * @throws \RuntimeException when somebody stops
     * @throws InvalidBrand
     *
     * @return array{InstallPlan|null, bool} and whether to do the rest as well
     */
    private function answers(InputInterface $input, OutputInterface $output, SymfonyStyle $io): array
    {
        $sets = $input->getOption(self::SETUP) === true;
        $plan = $this->questions->fromOptions($input);
        if ($plan !== null || ! $input->isInteractive()) {
            return [$plan, $sets];
        }
        $plan = $this->questions->ask($input, $output);
        if ($sets || ! $this->setup->isPossible()) {
            return [$plan, $sets];
        }
        $io->section('Ready to go');
        $io->text('It can clear the caches, run the database migrations, make the queue, give editors their rights and build the admin.');

        return [$plan, $io->confirm('Set everything up now?')];
    }

    private function withNewPackages(InstallPlan $plan, bool $sets, SymfonyStyle $io): int
    {
        $packages = $this->packages->require($plan->missingPackages(), $io->write(...));
        if ($packages->status === CheckStatus::Error) {
            $io->error($packages->message);

            return Command::FAILURE;
        }
        $options = [...$plan->answers, ...($sets ? ['--' . self::SETUP] : []), $io->isDecorated() ? '--ansi' : '--no-ansi'];

        return $this->packages->goOn($options, $io->write(...)) ? Command::SUCCESS : Command::FAILURE;
    }

    private static function line(CheckResult $result): string
    {
        $badge = match ($result->status) {
            CheckStatus::Error => '<error>FAIL</error>',
            CheckStatus::Warning => '<comment>WARN</comment>',
            default => '<info>OK</info>',
        };

        return \sprintf(' %s <info>%s</info>: %s', $badge, $result->label, $result->message);
    }

    /**
     * @return list<string>
     */
    private static function nextSteps(?InstallPlan $plan, bool $isSetUp): array
    {
        $setUp = $isSetUp ? ['Keep bin/console messenger:consume async running'] : [
            'Outside development, clear both caches: bin/adminconsole cache:clear and bin/websiteconsole cache:clear',
            'Run bin/console doctrine:migrations:migrate',
            'Run bin/console messenger:setup-transports, and keep bin/console messenger:consume async running',
            'Run bin/adminconsole sulu:admin:update-build; answer n when it asks to overwrite files',
            'Run bin/adminconsole yiggle:hive:grant-rights, or tick the rights of editors under Settings > User roles; without them the menus stay hidden',
        ];

        return [
            'Set YIGGLE_HIVE_DEFAULT_FROM_EMAIL in .env.local, and DEFAULT_URI to the address of your site: links in mails start with it',
            ...$setUp,
            'Give the pages of the bundle the layout of your site: link asset(\'yiggle/hive-bundle/hive.css\') in templates/base.html.twig, and set yiggle_hive.theme.page_template to base.html.twig',
            ...($plan->nextSteps ?? []),
            'Run bin/console yiggle:hive:check: every problem comes with its fix',
        ];
    }
}
