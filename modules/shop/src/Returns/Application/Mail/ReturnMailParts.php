<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application\Mail;

use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Application\Mail\Composition\StatusMailOccasion;
use Yiggle\Hive\Notification\Application\Mail\Port\MailContextProviderInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailPartsInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailPlace;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Returns\Application\CustomerReturns;
use Yiggle\Hive\Returns\Application\ReturnSite;
use Yiggle\Hive\Shop\Domain\FulfilmentMailType;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * The way to a return, in the mail that the order was sent.
 *
 * @internal
 */
final readonly class ReturnMailParts implements MailPartsInterface, MailContextProviderInterface
{
    public function __construct(
        private CustomerReturns $returns,
        private OrderRepositoryInterface $orders,
        private FormLocaleInterface $locale,
        private ReturnSite $site,
    ) {
    }

    #[\Override]
    public function templates(): array
    {
        return [
            MailPlace::Link->value => '@YiggleHive/returns/mail/_link',
        ];
    }

    #[\Override]
    public function context(FormInterface $form, SubmissionInterface $submission, ?StatusMailOccasion $statusMail): array
    {
        $order = $statusMail?->type instanceof FulfilmentMailType ? $this->orders->findBySubmission($submission) : null;
        $locale = $this->locale->of($form);
        $path = $order === null ? null : ($this->returns->of($order, $locale)[0] ?? null)?->url;

        return [
            'returnUrl' => $path === null ? null : $this->site->address($locale) . $path,
        ];
    }
}
