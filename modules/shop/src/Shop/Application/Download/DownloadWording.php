<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Download;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Application\Mail\Composition\MailWording;
use Yiggle\Hive\Notification\Application\Mail\Port\KindMailWordingInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Shared\Domain\Tax\SupplyKind;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Who only bought files has them already, and waits for no parcel.
 *
 * @internal
 */
final readonly class DownloadWording implements KindMailWordingInterface
{
    public function __construct(
        private OrderRepositoryInterface $orders,
        private Downloads $downloads,
        private TranslatorInterface $translator,
    ) {
    }

    #[\Override]
    public function wording(FormInterface $form, SubmissionInterface $submission): ?MailWording
    {
        $order = $this->orders->findBySubmission($submission);
        if ($order === null || ! self::isAllDigital($order) || $this->downloads->of($order, $this->translator->getLocale()) === []) {
            return null;
        }

        return new MailWording(
            $this->translator->trans('yiggle_hive.shop.download.mail_subject', [], 'yiggle_hive'),
            $this->translator->trans('yiggle_hive.shop.download.mail_text', [], 'yiggle_hive'),
        );
    }

    private static function isAllDigital(OrderInterface $order): bool
    {
        foreach ($order->getLines() as $line) {
            if ($line->getItemReference() !== null && $line->getTaxDecision()?->supplyKind !== SupplyKind::Digital) {
                return false;
            }
        }

        return true;
    }
}
