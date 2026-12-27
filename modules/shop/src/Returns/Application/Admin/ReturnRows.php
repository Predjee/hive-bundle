<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application\Admin;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Returns\Domain\Model\CustomerReturn;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\Domain\Joined;

/**
 * The returns as the list of the admin tells them.
 *
 * @internal
 */
final readonly class ReturnRows
{
    private const string KEY = 'yiggle_hive.returns.';

    private const array TONES = [
        'announced' => 'info',
        'received' => 'warning',
        'settled' => 'success',
        'cancelled' => 'neutral',
    ];

    public function __construct(
        private TranslatorInterface $translator,
        private SiteClock $clock,
    ) {
    }

    /**
     * @param list<CustomerReturn> $returns
     *
     * @return list<array<string, mixed>>
     */
    public function of(array $returns, string $locale): array
    {
        return array_map(fn (CustomerReturn $return): array => $this->row($return, $locale), $returns);
    }

    /**
     * @return array<string, mixed>
     */
    private function row(CustomerReturn $return, string $locale): array
    {
        $order = $return->getOrder();

        return [
            'id' => $return->getId(),
            // The order, where everything about it is done.
            'opens' => $return->getSubmissionUuid(),
            'label' => Joined::with(' · ', [$order->getCustomer()->companyName ?? $order->getBilling()->name, $return->getNumber()]),
            'sub' => Joined::with(' · ', [
                implode(', ', $return->texts()),
                $return->getReason() === null ? null : $this->translator->trans(self::KEY . 'reason.' . $return->getReason()->value, [], 'yiggle_hive', $locale),
                $this->clock->dateText($return->getChangedAt(), $locale, \IntlDateFormatter::MEDIUM),
            ]),
            'badges' => [[
                'tone' => self::TONES[$return->getState()->value],
                'text' => $this->translator->trans(self::KEY . 'state.' . $return->getState()->value, [], 'admin', $locale),
            ]],
        ];
    }
}
