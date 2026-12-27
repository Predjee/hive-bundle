<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Infrastructure\Console;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Shared\Domain\WholeNumber;
use Yiggle\Hive\Submission\Infrastructure\Doctrine\SubmissionPurger;

/**
 * Paid submissions can be anonymised instead, so amount, status, date and reference stay for the bookkeeping.
 *
 * @internal
 */
#[AsCommand(
    name: 'yiggle:hive:purge',
    description: 'Delete or anonymise submissions older than their retention period.',
)]
final class PurgeSubmissionsCommand extends Command
{
    public function __construct(
        private readonly SubmissionPurger $purger,
        #[Autowire(param: 'yiggle_hive.retention.anonymize_paid')]
        private readonly bool $anonymizePaidByDefault = false,
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function configure(): void
    {
        $this
            ->addOption('older-than', null, InputOption::VALUE_REQUIRED, 'Retention in months for all forms; without it every form uses its own retention period')
            ->addOption('form', null, InputOption::VALUE_REQUIRED, 'Only submissions of this form (UUID), requires --older-than')
            ->addOption('anonymize-paid', null, InputOption::VALUE_NONE, 'Keep paid or refunded submissions without their answers and files instead of deleting them (default: yiggle_hive.retention.anonymize_paid)')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Only count what would happen');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $option = $input->getOption('older-than');
        $form = \is_string($input->getOption('form')) ? $input->getOption('form') : null;
        $error = self::invalidOptions($option, $form);
        if ($error !== null) {
            $output->writeln('<error>' . $error . '</error>');

            return Command::INVALID;
        }

        $anonymizePaid = $this->anonymizePaidByDefault || (bool) $input->getOption('anonymize-paid');
        $dryRun = (bool) $input->getOption('dry-run');
        [$result, $period] = $option === null
            ? [$this->purger->purgeExpired($anonymizePaid, $dryRun), 'past the retention period of their form']
            : [$this->purger->purgeBefore(new \DateTimeImmutable(\sprintf('-%d months', (int) $option)), $form, $anonymizePaid, $dryRun), \sprintf('older than %d months', (int) $option)];

        $output->writeln(\sprintf(
            '%s %d submission(s) and anonymised %d paid submission(s) %s.',
            $dryRun ? 'Would delete' : 'Deleted',
            $result['deleted'],
            $result['anonymized'],
            $period,
        ));

        return Command::SUCCESS;
    }

    private static function invalidOptions(mixed $olderThan, ?string $form): ?string
    {
        return match (true) {
            $olderThan === null && $form !== null => '--form needs --older-than=<months>.',
            $olderThan !== null && (WholeNumber::of($olderThan) ?? 0) < 1 => '--older-than must be a number of months of at least 1.',
            default => null,
        };
    }
}
