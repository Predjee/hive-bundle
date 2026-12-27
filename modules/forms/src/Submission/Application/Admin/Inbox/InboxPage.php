<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin\Inbox;

use Yiggle\Hive\Form\Application\Admin\FormReferencesInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminQueryInterface;
use Yiggle\Hive\Submission\Application\Admin\SubmissionListRows;
use Yiggle\Hive\Submission\Domain\Model\FollowUpIsOff;

/**
 * A page of the admin inbox with the count per view and what the editor needs to know about the form.
 *
 * @internal
 */
final readonly class InboxPage
{
    public function __construct(
        private InboxFilters $filters,
        private SubmissionAdminQueryInterface $queries,
        private SubmissionListRows $rows,
        private FormReferencesInterface $references,
    ) {
    }

    /**
     * @return array<string, mixed>
     *
     * @throws FollowUpIsOff|\InvalidArgumentException when the narrowing does not fit the form
     */
    public function of(FormInterface $form, InboxPageRequest $request): array
    {
        $narrowing = $this->filters->narrowing($form, $request->filter);
        $filter = $this->filters->filterFor($request->view, $form, $narrowing);
        $result = $this->queries->findPageForForm($form->getUuid(), $request->page, $request->limit, $request->search, $filter);

        return [
            '_embedded' => [
                SubmissionAdminKeys::RESOURCE_KEY => $this->rows->of($result['items'], $request->locale),
            ],
            'total' => $result['total'],
            'page' => $request->page,
            'pages' => $request->pages($result['total']),
            'limit' => $request->limit,
            'counts' => $this->filters->counts($form, $request->search, $request->locale, $narrowing),
            'form' => [
                'published' => $form->isPublished(),
                'followUp' => $form->getSubmissionSettings()->followsUp(),
                // Only the empty inbox names the pages the form is on, as its next step.
                'pages' => $result['total'] === 0 ? array_column($this->references->referencingResources($form->getUuid()), 'title') : [],
            ],
        ];
    }
}
