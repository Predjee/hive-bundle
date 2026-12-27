<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Promotion;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\Domain\Joined;
use Yiggle\Hive\Shop\Application\Admin\Agreement\CoveringText;
use Yiggle\Hive\Shop\Domain\Model\Promotion;

/**
 * A promotion in the list: what it gives, to whom, on what and until when.
 *
 * @internal
 */
final readonly class PromotionRow
{
    private const string KEY = 'yiggle_hive.shop.promotion.';

    public function __construct(
        private CoveringText $covering,
        private SiteClock $clock,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @param string $locale      of the names
     * @param string $adminLocale of everything around them
     *
     * @return array{id: string, label: string, sub: string, badges: list<array{tone: string, text: string}>}
     */
    public function of(Promotion $promotion, string $locale, string $adminLocale): array
    {
        $now = $this->clock->now();
        [$state, $tone] = match (true) {
            $this->covering->isGroupGone($promotion) => ['group_gone', 'danger'],
            ! $promotion->isActive() => ['inactive', 'neutral'],
            $promotion->hasEnded($now) => ['ended', 'neutral'],
            $promotion->isOn($now) => ['active', 'success'],
            default => ['planned', 'info'],
        };

        return [
            'id' => $promotion->getId(),
            'label' => $promotion->getNames()->shownIn($locale),
            'sub' => Joined::with(' · ', [
                $this->trans($promotion->getPercent() === 100 ? 'row_free' : 'row_percent', $adminLocale, [
                    '{every}' => $promotion->getEvery(),
                    '{percent}' => $promotion->getPercent(),
                ]),
                ...$this->covering->of($promotion, $adminLocale),
                $this->moment('row_from', $state === 'planned' ? $promotion->getStartsAt() : null, $adminLocale),
                $this->moment('row_until', $promotion->getEndsAt(), $adminLocale),
            ]),
            'badges' => [[
                'tone' => $tone,
                'text' => $this->trans('state.' . $state, $adminLocale),
            ]],
        ];
    }

    private function moment(string $key, ?\DateTimeImmutable $moment, string $locale): string
    {
        return $moment === null ? '' : $this->trans($key, $locale, [
            '{moment}' => $this->clock->dateTimeText($moment, $locale),
        ]);
    }

    /**
     * @param array<string, string|int> $parameters
     */
    private function trans(string $key, string $locale, array $parameters = []): string
    {
        return $this->translator->trans(self::KEY . $key, $parameters, 'admin', $locale);
    }
}
