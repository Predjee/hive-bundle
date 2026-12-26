<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shared;

use Yiggle\Hive\Discount\Domain\Model\DiscountCode;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;

/**
 * The time zone of the business settings reaches the screens of every context.
 */
final class SiteTimeFunctionalTest extends FunctionalTestCase
{
    public function testADiscountCodeEndsAtTheTimeTheEditorEnteredWhereTheBusinessIs(): void
    {
        $shop = new ShopSettings();
        $shop->changeTimeZone(new \DateTimeZone('America/New_York'));
        $this->em->persist($shop);
        $this->em->flush();

        $this->client->jsonRequest('POST', '/admin/api/hive/discount-codes', [
            'code' => 'SUMMER',
            'type' => 'percentage',
            'value' => 10,
            'validUntil' => '2027-07-01T18:00:00',
        ]);

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('"validUntil":"2027-07-01T18:00:00"', (string) $this->client->getResponse()->getContent());
        self::assertSame(
            new \DateTimeImmutable('2027-07-01 22:00', new \DateTimeZone('UTC'))->getTimestamp(),
            $this->em->getRepository(DiscountCode::class)->findOneBy([
                'code' => 'SUMMER',
            ])?->getValidUntil()?->getTimestamp(),
        );
    }

    public function testWithoutBusinessSettingsItIsTheTimeZoneOfTheServer(): void
    {
        $clock = self::getContainer()->get(SiteClock::class);

        self::assertInstanceOf(SiteClock::class, $clock);
        self::assertSame('2027-07-01T18:00:00', $clock->read('2027-07-01T18:00:00')?->format('Y-m-d\TH:i:s'));
    }
}
