<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use PHPUnit\Framework\Attributes\DataProvider;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\CheckStatus;
use Yiggle\Hive\Shared\Domain\Tax\TaxJurisdiction;
use Yiggle\Hive\Shop\Infrastructure\Check\MarketRulesCheck;

/**
 * The setup check compares the shop with the rules of the countries it sells to, and says of which it knows none.
 */
final class MarketRulesFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    /**
     * @param list<CheckStatus> $expected
     */
    #[DataProvider('homes')]
    public function testTheRulesFollowWhereTheShopSells(string $home, array $expected): void
    {
        $settings = $this->em->getRepository(ShopSettings::class)->findOneBy([]) ?? new ShopSettings();
        $settings->changeBusiness($settings->business()->withHome(TaxJurisdiction::country($home), null));
        $this->em->persist($settings);
        $this->em->flush();
        $this->checkout();

        self::assertSame($expected, array_map(static fn (CheckResult $result): CheckStatus => $result->status, $this->check()));
    }

    /**
     * @return iterable<string, array{string, list<CheckStatus>}>
     */
    public static function homes(): iterable
    {
        yield 'in the EU: no withdrawal form and no documents by mail' => ['DE', [CheckStatus::Warning, CheckStatus::Warning]];
        yield 'elsewhere: nothing is known' => ['US', [CheckStatus::Ok, CheckStatus::Skipped]];
    }

    public function testAShopWithoutACheckoutIsNotCheckedYet(): void
    {
        self::assertSame([], $this->check());
    }

    /**
     * @return list<CheckResult>
     */
    private function check(): array
    {
        $check = self::getContainer()->get('test.market_rules_check');
        self::assertInstanceOf(MarketRulesCheck::class, $check);

        return $check->check();
    }
}
