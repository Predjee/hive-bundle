<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Infrastructure\Mail\Sulu;

use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\SubmissionAdminLinkInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Opens the form's submissions with this one selected. Outside a request, such as in a worker, the host sets
 * `framework.router.default_uri` or the link points nowhere.
 *
 * @internal
 */
final readonly class SuluSubmissionAdminLink implements SubmissionAdminLinkInterface
{
    private const string ADMIN_ROUTE = 'sulu_admin';

    public function __construct(
        private UrlGeneratorInterface $urls,
    ) {
    }

    #[\Override]
    public function url(SubmissionInterface $submission): string
    {
        return \sprintf(
            '%s#/forms/%s/submissions?submission=%s',
            $this->urls->generate(self::ADMIN_ROUTE, [], UrlGeneratorInterface::ABSOLUTE_URL),
            rawurlencode($submission->getForm()->getUuid()),
            rawurlencode($submission->getUuid()),
        );
    }
}
