<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Infrastructure\Sulu\Settings;

use Yiggle\Hive\Form\Domain\FieldType\AdminFieldTypeInterface;
use Yiggle\Hive\Payment\Domain\Model\PaymentSettings;
use Yiggle\Hive\Payment\Domain\Model\TransferOffer;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsSectionBuilder;
use Yiggle\Hive\Shared\Domain\Money\Currency;

/**
 * Who may pay by bank transfer afterwards on a form that is paid online, and up to which amount.
 *
 * @internal
 */
final class TransferFields
{
    public const string BUSINESSES = 'businessTransfer';

    public const string EVERYONE = 'consumerTransfer';

    public const string UP_TO = 'transferUpTo';

    public const array PAYLOAD_KEYS = [self::BUSINESSES, self::EVERYONE, self::UP_TO];

    private const string LABEL = 'yiggle_hive.commerce.payment.';

    private const string ALLOWED = PaymentConditions::ONLINE . ' && ' . self::BUSINESSES . ' == true';

    public static function build(SettingsSectionBuilder $section): void
    {
        $section->switch(self::BUSINESSES, self::LABEL . 'business_transfer')->colspan(8)
            ->visibleIf(PaymentConditions::ONLINE)
            ->help(self::LABEL . 'business_transfer_info');
        $section->switch(self::EVERYONE, self::LABEL . 'consumer_transfer')->colspan(8)
            ->visibleIf(self::ALLOWED)
            ->help(self::LABEL . 'consumer_transfer_info');
        $section->field(self::UP_TO, AdminFieldTypeInterface::MONEY_TYPE, self::LABEL . 'transfer_up_to')->colspan(4)
            ->visibleIf(self::ALLOWED)
            ->param('currency_field', 'currency')
            ->help(self::LABEL . 'transfer_up_to_info');
    }

    /**
     * @return array<string, string|bool|null>
     */
    public static function read(PaymentSettings $settings): array
    {
        $transfer = $settings->getTransfer();

        return [
            self::BUSINESSES => $transfer->toBusinesses,
            self::EVERYONE => $transfer->toEveryone,
            self::UP_TO => $transfer->upToMinor === null ? null : Currency::of($settings->getCurrency())->toDecimal($transfer->upToMinor),
        ];
    }

    /**
     * A missing value, or one that is no amount, keeps what is stored; an empty amount takes the limit away.
     *
     * @param PaymentSettings      $settings with the currency the amount is in
     * @param array<string, mixed> $payload
     */
    public static function write(PaymentSettings $settings, array $payload): PaymentSettings
    {
        $current = $settings->getTransfer();
        $businesses = $payload[self::BUSINESSES] ?? null;
        $everyone = $payload[self::EVERYONE] ?? null;
        $entered = \array_key_exists(self::UP_TO, $payload) ? $payload[self::UP_TO] : false;
        $upTo = \in_array($entered, [null, ''], true) ? null : Currency::of($settings->getCurrency())->read($entered) ?? $current->upToMinor;

        return $settings->withTransfer(new TransferOffer(
            \is_bool($businesses) ? $businesses : $current->toBusinesses,
            \is_bool($everyone) ? $everyone : $current->toEveryone,
            $upTo === null || $upTo <= 0 ? null : $upTo,
        ));
    }
}
