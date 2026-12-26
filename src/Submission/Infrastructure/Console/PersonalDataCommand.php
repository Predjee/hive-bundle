<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Infrastructure\Console;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Submission\Application\Privacy\PersonalDataInterface;
use Yiggle\Hive\Submission\Application\Privacy\PersonalDataSectionInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Infrastructure\Doctrine\PersonalDataFinder;

/**
 * GDPR access and erasure requests. A submission whose invoice the law requires to keep stays as a record without
 * answers.
 *
 * @internal
 */
#[AsCommand(name: 'yiggle:hive:personal-data', description: 'Find, export or delete the submissions that contain an e-mail address.')]
final class PersonalDataCommand extends Command
{
    public function __construct(
        private readonly PersonalDataFinder $finder,
        private readonly PersonalDataInterface $personalData,
        /**
         * @var iterable<PersonalDataSectionInterface>
         */
        #[AutowireIterator(PersonalDataSectionInterface::class)]
        private readonly iterable $sections = [],
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'E-mail address of the person')
            ->addOption('export', null, InputOption::VALUE_REQUIRED, 'Write the submissions as JSON to this file')
            ->addOption('delete', null, InputOption::VALUE_NONE, 'Delete the submissions and their uploads');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = mb_strtolower(trim((string) $input->getArgument('email')));
        if (filter_var($email, \FILTER_VALIDATE_EMAIL) === false) {
            $io->error('Pass a valid e-mail address.');

            return Command::INVALID;
        }

        $found = $this->finder->withEmail($email);
        $sections = array_values([...$this->sections]);
        $this->show($io, $found, $sections);

        $export = $input->getOption('export');
        if (\is_string($export) && $export !== '' && ! $this->export($io, $found, $export)) {
            return Command::FAILURE;
        }
        if ($input->getOption('delete') === true && $found !== []) {
            $this->erase($io, $found);
        }

        return Command::SUCCESS;
    }

    /**
     * @param list<SubmissionInterface> $found
     * @param list<PersonalDataSectionInterface> $sections
     */
    private function show(SymfonyStyle $io, array $found, array $sections): void
    {
        $io->table(
            ['Form', 'Submission', 'Date', 'Status', ...array_map(static fn (PersonalDataSectionInterface $section): string => $section->label(), $sections)],
            array_map(static fn (SubmissionInterface $submission): array => [
                $submission->getForm()->getTitle(),
                $submission->getUuid(),
                $submission->getCreatedAt()->format('d-m-Y H:i'),
                $submission->getStatus()->value,
                ...array_map(static fn (PersonalDataSectionInterface $section): string => $section->summarize($submission), $sections),
            ], $found),
        );
    }

    /**
     * @param list<SubmissionInterface> $found
     */
    private function export(SymfonyStyle $io, array $found, string $path): bool
    {
        $json = json_encode($this->personalData->export($found), \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR);
        if (@file_put_contents($path, $json) === false) {
            $io->error(\sprintf('Could not write %s.', $path));

            return false;
        }
        $io->success(\sprintf('Wrote %d submission(s) to %s.', \count($found), $path));

        return true;
    }

    /**
     * @param non-empty-list<SubmissionInterface> $found
     */
    private function erase(SymfonyStyle $io, array $found): void
    {
        if (! $io->confirm(\sprintf('Delete %d submission(s) and their uploads permanently?', \count($found)), false)) {
            return;
        }
        $kept = $this->personalData->erase($found);
        $io->success(\sprintf('Deleted %d submission(s).', \count($found) - $kept));
        if ($kept > 0) {
            $io->note(\sprintf('Kept %d submission(s) as a record without answers and uploads, as the law requires keeping their invoice.', $kept));
        }
    }
}
