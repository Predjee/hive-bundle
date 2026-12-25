<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Infrastructure\Console;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Yiggle\Hive\Crm\Application\Linking\ContactLinker;
use Yiggle\Hive\Crm\Domain\Repository\ContactLinkRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * For a site that had submissions before it had a CRM. What is linked already is left alone, so it can run again.
 *
 * @internal
 */
#[AsCommand(name: 'yiggle:hive:link-contacts', description: 'Find or make the contact of every completed submission that has none.')]
final class LinkContactsCommand extends Command
{
    private const int BATCH = 100;

    public function __construct(
        private readonly ContactLinkRepositoryInterface $links,
        private readonly SubmissionRepositoryInterface $submissions,
        private readonly ContactLinker $linker,
        private readonly EntityManagerInterface $em,
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $linked = 0;
        $without = 0;
        $after = null;
        while (($uuids = $this->links->unlinked($after, self::BATCH)) !== []) {
            foreach ($uuids as $uuid) {
                $submission = $this->submissions->findByUuid($uuid);
                $submission !== null && $this->linker->link($submission) ? ++$linked : ++$without;
            }
            $after = $uuids[array_key_last($uuids)];
            $this->em->clear();
        }
        new SymfonyStyle($input, $output)->success(\sprintf('%d submission(s) linked to a contact, %d without an email address left as they are.', $linked, $without));

        return Command::SUCCESS;
    }
}
