<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Composition;

use Yiggle\Hive\Form\Application\Locale\FormLocale;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Application\Mail\Branding\MailBrandingResolver;
use Yiggle\Hive\Submission\Application\Security\UrlOrigin;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Relative logo URLs point to the site the submission came from.
 *
 * @internal
 */
final readonly class MailEnvelopes
{
    public function __construct(
        private MailSender $sender,
        private MailBrandingResolver $branding,
        private FormLocale $locale,
    ) {
    }

    /**
     * Null when there is no valid sender address.
     */
    public function for(FormInterface $form, SubmissionInterface $submission): ?MailEnvelope
    {
        return $this->forForm($form, UrlOrigin::of($submission->getReturnUrl()));
    }

    /**
     * Without a submission to take the site from, a relative logo URL stays relative.
     */
    public function forForm(FormInterface $form, ?string $origin = null): ?MailEnvelope
    {
        $sender = $this->sender->of($form);
        if ($sender === null) {
            return null;
        }

        return new MailEnvelope($sender['email'], $sender['name'], $this->branding->resolve($form, $origin, $this->locale->of($form)));
    }
}
