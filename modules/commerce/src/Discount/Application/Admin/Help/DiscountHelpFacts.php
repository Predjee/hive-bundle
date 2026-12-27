<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Application\Admin\Help;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Discount\Application\Admin\DiscountAdminKeys;
use Yiggle\Hive\Discount\Application\Admin\DiscountListCriteria;
use Yiggle\Hive\Discount\Application\Admin\DiscountListQueryInterface;
use Yiggle\Hive\Discount\Domain\Model\DiscountStanding;
use Yiggle\Hive\Payment\Application\Admin\PaymentAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpFact;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpFactsProviderInterface;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpSubject;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpView;

/**
 * How many discounts visitors can use now, and how many have ended.
 *
 * @internal
 */
final readonly class DiscountHelpFacts implements HelpFactsProviderInterface
{
    private const string KEY = 'yiggle_hive.help.facts.discount.';

    public function __construct(
        private DiscountListQueryInterface $discounts,
        private ClockInterface $clock,
    ) {
    }

    #[\Override]
    public function views(): array
    {
        return [new HelpView(DiscountAdminKeys::DISCOUNT_LIST_VIEW, PaymentAdminKeys::SECURITY_CONTEXT)];
    }

    #[\Override]
    public function facts(string $view, HelpSubject $subject): array
    {
        $standings = $this->discounts->findPage(1, 1, new DiscountListCriteria($this->clock->now()))['standings'];

        return [HelpFact::of(self::KEY . 'standing', [
            'usable' => $standings[DiscountStanding::Usable->value] ?? 0,
            'ended' => $standings[DiscountStanding::Ended->value] ?? 0,
        ])];
    }
}
