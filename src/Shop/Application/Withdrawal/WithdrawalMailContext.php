<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Withdrawal;

use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Yiggle\Hive\Form\Application\Locale\FormLocale;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptInterface;
use Yiggle\Hive\Notification\Application\Mail\Composition\StatusMailOccasion;
use Yiggle\Hive\Notification\Application\Mail\Port\MailContextProviderInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderedGoods;
use Yiggle\Hive\Shop\Domain\FulfilmentMailType;
use Yiggle\Hive\Shop\Domain\Repository\ShopFormsInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * The date and time in the confirmation of a withdrawal, and the link to withdraw in the mails about an order.
 *
 * @internal
 */
final readonly class WithdrawalMailContext implements MailContextProviderInterface
{
    public const string ROUTE = 'hive_shop_withdrawal';

    public function __construct(
        private ShopFormsInterface $forms,
        private OrderRepositoryInterface $orders,
        private OrderedGoods $goods,
        private FormLocale $locale,
        private UrlGeneratorInterface $urls,
    ) {
    }

    #[\Override]
    public function context(FormInterface $form, SubmissionInterface $submission, ?StatusMailOccasion $statusMail): array
    {
        $locale = $this->locale->of($form);

        return [
            'withdrawnAt' => $form->getKind() !== WithdrawalFormKind::KEY || $statusMail !== null ? null : self::moment($submission->getCreatedAt(), $locale),
            'withdrawalUrl' => $statusMail === null || $statusMail->type instanceof FulfilmentMailType ? $this->url($submission, $locale) : null,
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

    private static function moment(\DateTimeImmutable $at, string $locale): string
    {
        // With its time zone, as this is the customer's proof of when it was sent.
        return (string) \IntlDateFormatter::formatObject($at, [\IntlDateFormatter::LONG, \IntlDateFormatter::LONG], $locale);
    }

    private function url(SubmissionInterface $submission, string $locale): ?string
    {
        $order = $this->orders->findBySubmission($submission);
        if ($order === null || ! $this->goods->hasItems($order) || $this->forms->idFor(WithdrawalFormKind::KEY, $locale) === null) {
            return null;
        }
        try {
            return $this->urls->generate(self::ROUTE, [
                '_locale' => $locale,
            ], UrlGeneratorInterface::ABSOLUTE_URL);
        } catch (RouteNotFoundException) {
            return null;
        }
    }
}
