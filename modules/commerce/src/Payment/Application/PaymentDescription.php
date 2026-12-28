<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Submission\Application\SubmissionNamesInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * What the customer reads at the provider and on a bank statement.
 *
 * @api
 */
final readonly class PaymentDescription
{
    /**
     * Leaves room for the reference within the 255 characters providers such as Mollie accept.
     */
    private const int MAX_TITLE_LENGTH = 200;

    public function __construct(
        private TranslatorInterface $translator,
        private ?SubmissionNamesInterface $names = null,
    ) {
    }

    public function for(SubmissionInterface $submission): string
    {
        $form = $submission->getForm();
        $own = $this->names?->ownNameOf($submission);

        return $own !== null ? mb_ucfirst($own) : $this->translator->trans('yiggle_hive.commerce.payment.description', [
            '%form%' => mb_substr($form->getTitle(), 0, self::MAX_TITLE_LENGTH),
            '%reference%' => $submission->getReference(),
        ], 'yiggle_hive', $form->getSubmissionSettings()->getLocale());
    }
}
