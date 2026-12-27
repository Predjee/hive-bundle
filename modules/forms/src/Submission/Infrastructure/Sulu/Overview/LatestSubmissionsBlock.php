<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Infrastructure\Sulu\Overview;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Yiggle\Hive\Form\Application\Admin\Overview\FormOverviewBlockInterface;
use Yiggle\Hive\Form\Application\Locale\FormLocale;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminQueryInterface;
use Yiggle\Hive\Submission\Application\Admin\SubmissionListRows;
use Yiggle\Hive\Submission\Application\Admin\SubmissionRowLabel;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Only for who may see submissions; date and status, never answers.
 *
 * @internal
 */
final readonly class LatestSubmissionsBlock implements FormOverviewBlockInterface
{
    private const int LIMIT = 5;

    public function __construct(
        private SubmissionAdminQueryInterface $submissions,
        private SecurityCheckerInterface $securityChecker,
        private SubmissionListRows $rows,
        private FormLocale $locales,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return 'latestSubmissions';
    }

    /**
     * Each item carries the inbox's row, so the overview shows the same badge as the inbox.
     *
     * @return array{total: int, items: list<array{id: string, createdAt: string, status: string, person: string, row: array<string, mixed>}>}|null
     */
    #[\Override]
    public function read(FormInterface $form): ?array
    {
        if (! $this->securityChecker->hasPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)) {
            return null;
        }

        $page = $this->submissions->findPageForForm($form->getUuid(), 1, self::LIMIT, null);
        $rows = [];
        foreach ($this->rows->of($page['items'], $this->locales->of($form)) as $row) {
            $rows[(string) $row['id']] = $row;
        }

        return [
            'total' => $page['total'],
            'items' => array_map(static fn (SubmissionInterface $submission): array => [
                'id' => $submission->getUuid(),
                'createdAt' => $submission->getCreatedAt()->format(\DATE_ATOM),
                'status' => $submission->getStatus()->value,
                'person' => (string) ($rows[$submission->getUuid()][SubmissionRowLabel::TITLE] ?? ''),
                'row' => $rows[$submission->getUuid()] ?? [],
            ], $page['items']),
        ];
    }
}
