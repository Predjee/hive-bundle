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
use Yiggle\Hive\Shared\Infrastructure\Install\HostConfiguration;
use Yiggle\Hive\Shared\Infrastructure\Install\HostInstaller;
use Yiggle\Hive\Shared\Infrastructure\Install\InstallPlan;

/**
 * @internal
 */
#[AsCommand(
    name: 'yiggle:hive:install',
    description: 'Choose what the site uses, import the routes and register the Stimulus controllers.',
    help: <<<'HELP'
        Asks where you keep products, what you sell them with and whether forms take payments, and writes that to
        <info>config/packages/yiggle_hive.yaml</info>. Writes <info>config/routes/yiggle_hive.yaml</info> unless the routes
        are already imported, and registers the bundle's Stimulus controllers in <info>assets/controllers.json</info>.

        Safe to run again: it never overwrites what the host has, and reports what it changed. It asks nothing when the
        bundle is configured already, or when you answer on the command line:

          <info>php %command.full_name% --pim=own --shop=own --payments</info>
        HELP,
)]
final class InstallCommand extends Command
{
    public function __construct(
        private readonly HostInstaller $installer,
        private readonly HostConfiguration $configuration,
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

        $results = [$this->installer->routes(install: true), $this->installer->controllers(install: true)];
        if ($plan !== null) {
            $results[] = $this->configuration->apply($plan->configuration);
        }
        array_walk($results, static fn (CheckResult $result) => $io->writeln(self::line($result)));
        $io->section('Next steps');
        $io->listing(self::nextSteps($plan));

        return array_any($results, static fn (CheckResult $result): bool => $result->status === CheckStatus::Error) ? Command::FAILURE : Command::SUCCESS;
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
            'Set YIGGLE_HIVE_DEFAULT_FROM_EMAIL in .env.local',
            'Run bin/console doctrine:migrations:migrate',
            'Add the admin package to assets/admin and run bin/adminconsole sulu:admin:update-build',
            'Route the background messages to an async transport and run a consumer',
            ...($plan->nextSteps ?? []),
            'Run bin/console yiggle:hive:check: every problem comes with its fix',
        ];
    }
}
