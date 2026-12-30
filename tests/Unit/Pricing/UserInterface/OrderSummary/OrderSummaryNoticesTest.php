<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Pricing\UserInterface\OrderSummary;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Translation\LocaleSwitcher;
use Yiggle\Hive\Form\Application\Locale\FormLocale;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Receipt\Receipt;
use Yiggle\Hive\Form\Domain\Receipt\UnmetDiscountMinimum;
use Yiggle\Hive\Pricing\Application\OrderSummary\OrderSummaryNotice;
use Yiggle\Hive\Pricing\Application\OrderSummary\OrderSummaryNoticeKind;
use Yiggle\Hive\Pricing\Application\OrderSummary\OrderSummaryNoticeProviderInterface;
use Yiggle\Hive\Pricing\UserInterface\OrderSummary\DiscountMinimumNotice;
use Yiggle\Hive\Pricing\UserInterface\OrderSummary\OrderSummaryNotices;
use Yiggle\Hive\Pricing\UserInterface\OrderSummary\PriceChangeWatch;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Tests\Support\Shared\OneLanguage;

final class OrderSummaryNoticesTest extends TestCase
{
    public function testTheHostsNoticesFollowTheBundlesOwn(): void
    {
        $host = new class() implements OrderSummaryNoticeProviderInterface {
            public function notices(FormInterface $form, Money $total): iterable
            {
                yield OrderSummaryNotice::message($total->minor . ' ' . $total->currency);
            }
        };
        $notices = new OrderSummaryNotices(new PriceChangeWatch(new RequestStack()), new DiscountMinimumNotice(new MoneyFormatter(), new FormLocale(new LocaleSwitcher('en', []), new OneLanguage())), [$host]);

        self::assertEquals([
            new OrderSummaryNotice(OrderSummaryNoticeKind::DiscountMinimum, 'SPRING', [
                '%minimum%' => '€50.00',
                '%missing%' => '€10.00',
            ]),
            new OrderSummaryNotice(OrderSummaryNoticeKind::Message, '4000 EUR'),
        ], $notices->of(new Form('form'), new Receipt([], 4000, unmetDiscount: new UnmetDiscountMinimum('SPRING', 5000, 4000))));
    }
}
