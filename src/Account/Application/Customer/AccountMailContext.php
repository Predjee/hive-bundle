<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Customer;

use Yiggle\Hive\Account\Domain\Repository\ShownFormsInterface;
use Yiggle\Hive\Form\Application\Locale\FormLocale;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptInterface;
use Yiggle\Hive\Notification\Application\Mail\Composition\StatusMailOccasion;
use Yiggle\Hive\Notification\Application\Mail\Port\MailContextProviderInterface;
use Yiggle\Hive\Ordering\Application\Order\OrdersOfSubmissionsInterface;
use Yiggle\Hive\Shared\Application\Url\WebsitePathsInterface;
use Yiggle\Hive\Submission\Application\Security\UrlOrigin;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * The way to the account in the mails to a customer, when what the mail is about is in it.
 *
 * @internal
 */
final readonly class AccountMailContext implements MailContextProviderInterface
{
    public function __construct(
        private ShownFormsInterface $shown,
        private FormLocale $locale,
        private WebsitePathsInterface $paths,
        private ?OrdersOfSubmissionsInterface $orders = null,
    ) {
    }

    #[\Override]
    public function context(FormInterface $form, SubmissionInterface $submission, ?StatusMailOccasion $statusMail): array
    {
        $site = UrlOrigin::of($submission->getReturnUrl());
        $isOrder = ($this->orders?->ordersOf([$submission->getUuid()]) ?? []) !== [];
        $isShown = $isOrder || $this->shown->contains($form);

        return [
            'accountUrl' => $site === null || ! $isShown ? null : $site . $this->paths->path('hive_account', [
                '_locale' => $this->locale->of($form),
            ]),
        ];
    }

    #[\Override]
    public function variableNames(FormInterface $form): array
    {
        return [];
    }

    #[\Override]
    public function variables(FormInterface $form, SubmissionInterface $submission, ReceiptInterface $receipt): array
    {
        return [];
    }
}
