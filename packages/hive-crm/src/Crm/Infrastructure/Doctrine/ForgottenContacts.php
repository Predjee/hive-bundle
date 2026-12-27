<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Events;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * A submission that was made anonymous no longer says who sent it.
 *
 * @internal
 */
#[AsDoctrineListener(Events::postUpdate)]
final readonly class ForgottenContacts
{
    public function postUpdate(PostUpdateEventArgs $event): void
    {
        $submission = $event->getObject();
        if ($submission instanceof SubmissionInterface && $submission->getData() === []) {
            $event->getObjectManager()->getConnection()->delete('hive_crm_contact_links', [
                'submission_uuid' => $submission->getUuid(),
            ]);
        }
    }
}
