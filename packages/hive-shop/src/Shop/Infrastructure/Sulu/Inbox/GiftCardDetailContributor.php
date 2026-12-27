<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Inbox;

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
        private MoneyFormatter $money = new MoneyFormatter(),
    ) {
    }

    #[\Override]
    public function sections(SubmissionInterface $submission, string $locale): array
    {
        $sections = [];
        foreach ($this->cards->usedFor($submission->getUuid()) as $card) {
            $paid = $card->paidFor($submission->getUuid());
            if ($paid > 0) {
                $sections[] = SubmissionDetailSection::notice(NoticeTone::Info, $this->translator->trans('yiggle_hive.shop.gift_card.on_order', [
                    '%amount%' => $this->money->format($paid, $card->getAmount()->currency, $locale),
                    '%ending%' => GiftCardCode::ending($card->getCode()),
                ], 'admin', $locale));
            }
        }

        return $sections;
    }
}
