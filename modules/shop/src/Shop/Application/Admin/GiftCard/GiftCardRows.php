<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\GiftCard;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\Domain\Joined;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Domain\GiftCardCode;
use Yiggle\Hive\Shop\Domain\GiftCardMove;
use Yiggle\Hive\Shop\Domain\Model\GiftCard;
use Yiggle\Hive\Shop\Domain\Model\GiftCardUse;

/**
 * A gift card in the list, and what happened with it.
 *
 * @internal
 */
final readonly class GiftCardRows
{
    private const string KEY = 'yiggle_hive.shop.gift_card.';

    public function __construct(
        private SiteClock $clock,
        private TranslatorInterface $translator,
        private MoneyFormatter $money = new MoneyFormatter(),
    ) {
    }

    /**
     * @return array{id: string, label: string, sub: string, badges: list<array{tone: string, text: string}>}
     */
    public function of(GiftCard $card, string $locale): array
    {
        [$state, $tone] = $this->state($card);

        return [
            'id' => $card->getId(),
            'label' => $this->trans('row', $locale, [
                '{balance}' => $this->amount($card->getBalance(), $locale),
                '{ending}' => GiftCardCode::ending($card->getCode()),
            ]),
            'sub' => Joined::with(' · ', [
                $this->trans('worth', $locale, [
                    '{amount}' => $this->amount($card->getAmount(), $locale),
                ]),
                $card->getEmail(),
                $card->getNote(),
                $card->getValidUntil() === null ? null : $this->trans('until', $locale, [
                    '{date}' => $this->clock->dateText($card->getValidUntil(), $locale),
                ]),
            ]),
            'badges' => [[
                'tone' => $tone,
                'text' => $this->trans('state.' . $state, $locale),
            ]],
        ];
    }

    /**
     * What somebody reads to explain the balance, a line for each time.
     */
    public function history(GiftCard $card, string $locale): string
    {
        $made = $this->trans($card->getSoldWith() === null ? 'history.made' : 'history.sold', $locale, [
            '{date}' => $this->clock->dateText($card->getMadeAt(), $locale),
            '{amount}' => $this->amount($card->getAmount(), $locale),
        ]);
        $uses = array_filter($card->getUses(), static fn (GiftCardUse $use): bool => $use->getMove() !== GiftCardMove::Released);

        return implode("\n", [
            $made,
            ...$card->getEmail() === null ? [] : [$this->trans('history.for', $locale, [
                '{email}' => $card->getEmail(),
            ])],
            ...array_values(array_map(fn (GiftCardUse $use): string => $this->trans(match ($use->getMove()) {
                GiftCardMove::Held => 'history.held',
                GiftCardMove::Returned => 'history.returned',
                default => 'history.used',
            }, $locale, [
                '{date}' => $this->clock->dateText($use->getMovedAt(), $locale),
                '{amount}' => $this->amount(new Money($use->getAmountMinor(), $card->getAmount()->currency), $locale),
            ]), $uses)),
            $this->trans('history.left', $locale, [
                '{amount}' => $this->amount($card->getBalance(), $locale),
            ]),
        ]);
    }

    /**
     * @return array{string, string} the state and its tone
     */
    private function state(GiftCard $card): array
    {
        return match (true) {
            $card->isBlocked() => ['blocked', 'danger'],
            $card->getBalance()->minor === 0 => ['used_up', 'neutral'],
            $card->hasExpired($this->clock->now()) => ['expired', 'neutral'],
            default => ['usable', 'success'],
        };
    }

    private function amount(Money $amount, string $locale): string
    {
        return $this->money->format($amount->minor, $amount->currency, $locale);
    }

    /**
     * @param array<string, string> $parameters
     */
    private function trans(string $key, string $locale, array $parameters = []): string
    {
        return $this->translator->trans(self::KEY . $key, $parameters, 'admin', $locale);
    }
}
