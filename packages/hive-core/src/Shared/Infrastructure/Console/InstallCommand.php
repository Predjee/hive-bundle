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
use Yiggle\Hive\Shared\Application\Install\InstallBlock;
use Yiggle\Hive\Shared\Infrastructure\Install\HostAdminBuild;
use Yiggle\Hive\Shared\Infrastructure\Install\HostConfiguration;
use Yiggle\Hive\Shared\Infrastructure\Install\HostInstaller;
use Yiggle\Hive\Shared\Infrastructure\Install\HostMessenger;
use Yiggle\Hive\Shared\Infrastructure\Install\HostPackages;
use Yiggle\Hive\Shared\Infrastructure\Install\InstallPlan;

/**
 * @internal
 */
#[AsCommand(
    name: self::NAME,
    description: 'Choose what the site uses and connect the bundle: routes, controllers, queue and admin.',
    help: <<<'HELP'
        Asks where you keep products, what you sell them with and whether forms take payments, gets the packages for it and writes it to
        <info>config/packages/yiggle_hive.yaml</info>. Writes <info>config/routes/yiggle_hive.yaml</info> unless the routes
        are already imported, registers the bundle's Stimulus controllers in <info>assets/controllers.json</info>, sends its background
        messages to the queue in <info>config/packages/yiggle_hive_messenger.yaml</info> and adds its admin to <info>assets/admin</info>.

        Safe to run again: it never overwrites what the host has, and reports what it changed. It asks nothing when the
        bundle is configured already, or when you answer on the command line:

          <info>php %command.full_name% --pim=own --shop=own --payments</info>
        HELP,
)]
final class InstallCommand extends Command
{
    public const string NAME = 'yiggle:hive:install';

    public function __construct(
        private readonly HostPackages $packages,
        private readonly HostInstaller $installer,
        private readonly HostConfiguration $configuration,
        private readonly HostMessenger $messenger,
        private readonly HostAdminBuild $adminBuild,
        private readonly InstallQuestions $questions,
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function configure(): void
    {
        foreach (InstallBlock::cases() as $block) {
            $this->addOption($block->value, null, InputOption::VALUE_REQUIRED, $block->question() . ' none, own, or what a bridge adds');
        }
        $this->addOption(InstallQuestions::PAYMENTS, null, InputOption::VALUE_NONE, 'Forms take payments');
        $this->addOption(InstallQuestions::NO_FORMS, null, InputOption::VALUE_NONE, 'The site only shows its catalogue');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Yiggle Hive install');
        try {
            $plan = $this->questions->fromOptions($input);
        } catch (\InvalidArgumentException $wrong) {
            $io->error($wrong->getMessage());

            return Command::INVALID;
        }
        if ($plan === null && $input->isInteractive() && $this->configuration->file() === null) {
            $plan = $this->questions->ask($io);
        }

        if ($plan !== null && $plan->missingPackages() !== []) {
            return $this->withNewPackages($plan, $io);
        }
        $results = $this->connect($plan);
        array_walk($results, static fn (CheckResult $result) => $io->writeln(self::line($result)));
        $io->section('Next steps');
        $io->listing(self::nextSteps($plan));

        return array_any($results, static fn (CheckResult $result): bool => $result->status === CheckStatus::Error) ? Command::FAILURE : Command::SUCCESS;
    }

    private function withNewPackages(InstallPlan $plan, SymfonyStyle $io): int
    {
        $packages = $this->packages->require($plan->missingPackages(), $io->write(...));
        if ($packages->status === CheckStatus::Error) {
            $io->error($packages->message);

            return Command::FAILURE;
        }

        return $this->packages->goOn($plan->answers, $io->write(...)) ? Command::SUCCESS : Command::FAILURE;
    }

    /**
     * @return list<CheckResult>
     */
    private function connect(?InstallPlan $plan): array
    {
        $results = [$this->installer->routes(install: true), $this->installer->controllers(install: true), $this->messenger->install(), $this->adminBuild->install()];
        if ($plan !== null) {
            $results[] = $this->configuration->apply($plan->configuration);
        }
        $this->installer->refresh();

        return $results;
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
    private static function nextSteps(?InstallPlan $plan): array
    {
        return [
            'Set YIGGLE_HIVE_DEFAULT_FROM_EMAIL in .env.local, and DEFAULT_URI to the address of your site: links in mails start with it',
            'Outside development, clear both caches: bin/adminconsole cache:clear and bin/websiteconsole cache:clear',
            'Run bin/console doctrine:migrations:migrate',
            'Run bin/console messenger:setup-transports, and keep bin/console messenger:consume async running',
            'Run bin/adminconsole sulu:admin:update-build; answer n when it asks to overwrite files',
            'Run bin/adminconsole yiggle:hive:grant-rights, or tick the rights of editors under Settings > User roles; without them the menus stay hidden',
            'Give the pages of the bundle the layout of your site: link asset(\'yiggle/hive-bundle/hive.css\') in templates/base.html.twig, and set yiggle_hive.theme.page_template to base.html.twig',
            ...($plan->nextSteps ?? []),
            'Run bin/console yiggle:hive:check: every problem comes with its fix',
        ];
    }
}
