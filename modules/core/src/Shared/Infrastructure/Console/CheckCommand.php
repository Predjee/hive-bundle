<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Console;

use Doctrine\DBAL\Exception\TableNotFoundException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\CheckStatus;
use Yiggle\Hive\Shared\Application\Check\SetupCheckInterface;

/**
 * @internal
 */
#[AsCommand(
    name: 'yiggle:hive:check',
    description: 'Check the host setup: migrations, Messenger, admin build, uploads, mailer and Commerce.',
    help: <<<'HELP'
        Runs every setup check and exits non-zero when one fails, so deploy and CI scripts can stop on it.

          <info>php %command.full_name%</info>            fails on errors
          <info>php %command.full_name% --strict</info>   fails on warnings too
          <info>php %command.full_name% -v</info>         also says what is fine, and why
        HELP,
)]
final class CheckCommand extends Command
{
    /**
     * @param iterable<SetupCheckInterface> $checks
     */
    public function __construct(
        #[AutowireIterator(SetupCheckInterface::class)]
        private readonly iterable $checks,
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function configure(): void
    {
        $this->addOption('strict', null, InputOption::VALUE_NONE, 'Treat warnings as failures.');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new HiveStyle($input, $output);
        $strict = $input->getOption('strict') === true;
        $io->banner('Is everything set up?');
        $results = [...$this->results()];
        $toDo = array_values(array_filter($results, static fn (CheckResult $result): bool => $result->status->fails(true)));
        $fine = array_values(array_filter($results, static fn (CheckResult $result): bool => $result->status === CheckStatus::Ok));

        array_walk($toDo, $io->result(...));
        if ($output->isVerbose()) {
            $rest = array_filter($results, static fn (CheckResult $result): bool => ! $result->status->fails(true));
            array_walk($rest, $io->result(...));
        } elseif ($fine !== []) {
            $io->result(CheckResult::ok(\sprintf('%d fine', \count($fine)), implode(', ', array_column($fine, 'label')) . '. Add -v to read them.'));
        }

        return self::conclude($io, $toDo, $strict);
    }

    /**
     * @param list<CheckResult> $toDo
     */
    private static function conclude(HiveStyle $io, array $toDo, bool $strict): int
    {
        $failed = \count(array_filter($toDo, static fn (CheckResult $result): bool => $result->status->fails($strict)));
        $io->section(match (true) {
            $failed > 0 => \sprintf('%d to solve first', $failed),
            $toDo !== [] => \sprintf('Hive works, with %d to look at', \count($toDo)),
            default => 'Everything is set up',
        });
        $io->newLine();

        return $failed > 0 ? Command::FAILURE : Command::SUCCESS;
    }

    /**
     * @return iterable<CheckResult>
     */
    private function results(): iterable
    {
        foreach ($this->checks as $check) {
            try {
                yield from $check->check();
            } catch (TableNotFoundException) {
                yield CheckResult::error(self::nameOf($check), 'Its tables are not there yet. Run "bin/console doctrine:migrations:migrate".');
            } catch (\Throwable $problem) {
                yield CheckResult::error(self::nameOf($check), $problem->getMessage());
            }
        }
    }

    private static function nameOf(SetupCheckInterface $check): string
    {
        return new \ReflectionClass($check)->getShortName();
    }
}
