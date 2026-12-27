<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Submission\Application\Privacy\PersonalDataInterface;
use Yiggle\Hive\Submission\Application\Privacy\PersonalDataSectionInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * @internal
 */
final readonly class StoredPersonalData implements PersonalDataInterface
{
    /**
     * @param iterable<PersonalDataSectionInterface> $sections
     */
    public function __construct(
        private SubmissionPurger $purger,
        private EntityManagerInterface $em,
        #[AutowireIterator(PersonalDataSectionInterface::class)]
        private iterable $sections = [],
    ) {
    }

    #[\Override]
    public function export(array $submissions): array
    {
        return array_map($this->exportOne(...), $submissions);
    }

    #[\Override]
    public function erase(array $submissions): int
    {
        $kept = 0;
        foreach ($submissions as $submission) {
            $kept += $this->purger->erase($submission) ? 0 : 1;
        }
        $this->em->flush();

        return $kept;
    }

    /**
     * @return array<string, mixed>
     */
    private function exportOne(SubmissionInterface $submission): array
    {
        $beside = [];
        foreach ($this->sections as $section) {
            $beside[$section->key()] = $section->export($submission);
        }

        return [
            'form' => $submission->getForm()->getTitle(),
            'submission' => $submission->getUuid(),
            'createdAt' => $submission->getCreatedAt()->format(\DATE_ATOM),
            'status' => $submission->getStatus()->value,
            ...$beside,
            'total' => $submission->getTotalAmount(),
            'answers' => $submission->getData(),
        ];
    }
}
