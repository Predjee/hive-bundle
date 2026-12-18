<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Composition;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailContextProviderInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * What other contexts add to a submission mail.
 *
 * @internal
 */
final readonly class MailContributions
{
    /**
     * @param iterable<MailContextProviderInterface> $contextProviders
     */
    public function __construct(
        #[AutowireIterator(MailContextProviderInterface::TAG)]
        private iterable $contextProviders = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function context(FormInterface $form, SubmissionInterface $submission, bool $statusMail): array
    {
        $context = [];
        foreach ($this->contextProviders as $provider) {
            $context = [...$context, ...$provider->context($form, $submission, $statusMail)];
        }

        return $context;
    }
}
