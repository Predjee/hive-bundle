<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Inbox;

use Symfony\Component\Clock\ClockInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Shop\Domain\GiftCardCode;
use Yiggle\Hive\Shop\Domain\Repository\GiftCardRepositoryInterface;
use Yiggle\Hive\Submission\Application\Admin\NoticeTone;
use Yiggle\Hive\Submission\Application\Admin\SubmissionDetailSection;
use Yiggle\Hive\Submission\Application\Admin\SubmissionSectionsInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * On an order: what a gift card paid of it.
 *
 * @internal
 */
final readonly class GiftCardDetailContributor implements SubmissionSectionsInterface
{
    public function __construct(
        private GiftCardRepositoryInterface $cards,
        private TranslatorInterface $translator,
        private ClockInterface $clock,
        private MoneyFormatter $money = new MoneyFormatter(),
    ) {
    }

    #[\Override]
    public function sections(SubmissionInterface $submission, string $locale): array
    {
        $sections = $this->soldAndSpent($submission->getUuid(), $locale);
        foreach ($this->cards->usedFor($submission->getUuid()) as $card) {
            $paid = $card->paidFor($submission->getUuid());
            if ($paid > 0) {
                $sections[] = SubmissionDetailSection::notice(NoticeTone::Info, $this->translator->trans('yiggle_hive.shop.gift_card.on_order', [
                    '%amount%' => $this->money->format($paid, $card->getAmount()->currency, $locale),
                    '%ending%' => GiftCardCode::ending($card->getCode()),
                ], 'admin', $locale));
                if ($card->isBlocked() || $card->hasExpired($this->clock->now())) {
                    $sections[] = SubmissionDetailSection::notice(NoticeTone::Problem, $this->translator->trans('yiggle_hive.shop.gift_card.on_order_ended', [], 'admin', $locale));
                }
            }
        }

        return $sections;
    }

    /**
     * @return list<SubmissionDetailSection>
     */
    private function soldAndSpent(string $submissionUuid, string $locale): array
    {
        $sections = [];
        foreach ($this->cards->soldWith($submissionUuid) as $card) {
            $spent = $card->getAmount()->minor - $card->getBalance()->minor;
            if ($spent > 0 && ! $card->isBlocked()) {
                $sections[] = SubmissionDetailSection::notice(NoticeTone::Info, $this->translator->trans('yiggle_hive.shop.gift_card.sold_and_spent', [
                    '%amount%' => $this->money->format($spent, $card->getAmount()->currency, $locale),
                    '%ending%' => GiftCardCode::ending($card->getCode()),
                ], 'admin', $locale));
            }
        }

        return $sections;
    }
}
