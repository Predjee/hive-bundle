<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tax\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Ordering\Application\Admin\OrderingActivity;
use Yiggle\Hive\Ordering\Application\Admin\OrderingActivityLogInterface;
use Yiggle\Hive\Ordering\Application\Admin\Shop\InvalidShopSettings;
use Yiggle\Hive\Ordering\Application\Admin\Shop\ShopSettingsAlertInterface;
use Yiggle\Hive\Ordering\Domain\Repository\ShopSettingsRepositoryInterface;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\Domain\Country\EuMemberStates;
use Yiggle\Hive\Tax\Application\Admin\Message\AddTaxRateMessage;
use Yiggle\Hive\Tax\Application\SellerTaxProfileInterface;
use Yiggle\Hive\Tax\Domain\Model\TaxRateEntry;
use Yiggle\Hive\Tax\Domain\Repository\TaxRateEntryRepositoryInterface;

/**
 * A start in the past would rewrite what applied then, so the earliest start is today.
 *
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class AddTaxRateMessageHandler
{
    private const string ERROR = 'yiggle_hive.commerce.shop_settings.errors.';

    public function __construct(
        private TaxRateEntryRepositoryInterface $entries,
        private SellerTaxProfileInterface $seller,
        private ShopSettingsRepositoryInterface $settings,
        private OrderingActivityLogInterface $activityLog,
        private ShopSettingsAlertInterface $alert,
        private SiteClock $clock,
    ) {
    }

    /**
     * @throws InvalidShopSettings
     */
    public function __invoke(AddTaxRateMessage $message): TaxRateEntry
    {
        $input = $message->input;
        $country = $this->country($input->country);
        $category = $input->taxCategory();
        $rate = $input->ratePpm();
        $validFrom = $this->validFrom($input->day());

        $entry = new TaxRateEntry($country, $category, $rate, $validFrom, $message->userId, $this->clock->now());
        $this->entries->add($entry);

        $settings = $this->settings->find();
        $this->activityLog->record(OrderingActivity::taxRateAdded($settings, $entry));
        $invoiceEmail = $settings?->invoicing()->invoiceEmail();
        $this->alert->sensitiveSettingsChanged([OrderingActivity::TAX_RATE], $invoiceEmail === null || $invoiceEmail === '' ? [] : [$invoiceEmail]);

        return $entry;
    }

    /**
     * Another member state only for an EU seller taking over a rate from the official rate check.
     */
    private function country(?string $value): string
    {
        $home = $this->seller->getJurisdiction()->country;
        if ($value === null || $value === '' || $value === $home) {
            return $home;
        }
        if (! EuMemberStates::contains($value) || ! EuMemberStates::contains($home)) {
            throw InvalidShopSettings::for('country', self::ERROR . 'country');
        }

        return $value;
    }

    /**
     * A rate starts today at the earliest; one already in force is changed by adding a new one.
     */
    private function validFrom(\DateTimeImmutable $day): \DateTimeImmutable
    {
        if ($day < $this->clock->today()) {
            throw InvalidShopSettings::for('validFrom', self::ERROR . 'tax_rate_date');
        }

        return $day;
    }
}
