<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Infrastructure\Console;

use Psr\Clock\ClockInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Yiggle\Hive\Crm\Application\People\PeopleInterface;
use Yiggle\Hive\Crm\Domain\Repository\ContactTracesInterface;
use Yiggle\Hive\Shared\Domain\WholeNumber;

/**
 * Submissions go after their retention; this takes the contacts that were only there because of them. One an editor added stays.
 *
 * @internal
 */
#[AsCommand(name: 'yiggle:hive:forget-contacts', description: 'Remove the contacts the bundle made that no submission is left of.')]
final class ForgetContactsCommand extends Command
{
    private const int DEFAULT_MONTHS = 12;

    public function __construct(
        private readonly ContactTracesInterface $traces,
        private readonly PeopleInterface $people,
        private readonly ClockInterface $clock,
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function configure(): void
    {
        $this
            ->addOption('months', null, InputOption::VALUE_REQUIRED, 'Only those made at least this many months ago', (string) self::DEFAULT_MONTHS)
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Only count them');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $months = WholeNumber::of($input->getOption('months')) ?? 0;
        if ($months < 1) {
            $io->error('Pass a number of months of 1 or more.');

            return Command::INVALID;
        }
        $leftOver = $this->traces->leftOver($this->clock->now()->modify(\sprintf('-%d months', $months)));
        if ($input->getOption('dry-run') === true) {
            $io->success(\sprintf('%d contact(s) would be removed.', \count($leftOver)));

            return Command::SUCCESS;
        }
        $removed = \count(array_filter($leftOver, $this->people->remove(...)));
        $this->traces->erase($leftOver);
        $io->success(\sprintf('Removed %d contact(s).', $removed));

        return Command::SUCCESS;
    }
}
