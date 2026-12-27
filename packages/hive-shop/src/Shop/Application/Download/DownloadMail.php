<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Download;

use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Application\Mail\Composition\StatusMailOccasion;
use Yiggle\Hive\Notification\Application\Mail\Port\MailContextProviderInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailPartsInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailPlace;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Submission\Application\Security\UrlOrigin;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * The way to the files in every mail about an order that has them.
 *
 * @internal
 */
final readonly class DownloadMail implements MailContextProviderInterface, MailPartsInterface
{
    public function __construct(
        private OrderRepositoryInterface $orders,
        private DownloadLink $link,
        private FormLocaleInterface $locale,
    ) {
    }

    #[\Override]
    public function context(FormInterface $form, SubmissionInterface $submission, ?StatusMailOccasion $statusMail): array
    {
        $site = UrlOrigin::of($submission->getReturnUrl());
        $order = $site === null ? null : $this->orders->findBySubmission($submission);
        $path = $order === null ? null : $this->link->of($order, $this->locale->of($form));

        return [
            'downloadsUrl' => $path === null ? null : $site . $path,
        ];
    }

    #[\Override]
    public function templates(): array
    {
        return [
            MailPlace::Action->value => '@YiggleHive/shop/mail/_downloads',
        ];
    }
}
