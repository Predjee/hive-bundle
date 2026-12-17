<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Admin\Shop\Section;

use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Yiggle\Hive\Ordering\Application\Admin\Shop\ShopSettingsInput;
use Yiggle\Hive\Ordering\Application\Admin\Shop\ShopSettingsSectionMapperInterface;
use Yiggle\Hive\Ordering\Application\PaymentReference\PaymentReferenceSchemes;
use Yiggle\Hive\Ordering\Domain\Model\Shop\PaymentDetails;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;

/**
 * The bank account, the payment reference scheme and term, and the time zone the due dates are counted in.
 *
 * @internal
 */
#[AsTaggedItem(priority: 30)]
final readonly class PaymentSectionMapper implements ShopSettingsSectionMapperInterface
{
    private const array BANK_ACCOUNT_FIELDS = ['bankAccount', 'bic', 'bankCode', 'bankName'];

    public function __construct(
        private PaymentReferenceSchemes $paymentReferenceSchemes,
    ) {
    }

    #[\Override]
    public function apply(ShopSettings $settings, ShopSettingsInput $input): void
    {
        $payment = $settings->payment();
        if ($input->hasAny(self::BANK_ACCOUNT_FIELDS)) {
            $payment = $payment->withBankAccount(BankAccountInput::of($payment->bankAccount(), $input, $settings->business()->country()));
        }
        if ($input->has('paymentReferenceScheme')) {
            $payment = $payment->withPaymentReferenceScheme($this->scheme($input));
        }
        if ($input->has('paymentTermDays')) {
            $payment = $payment->withPaymentTerm(self::termDays($input));
        }
        $settings->changePayment($payment);
        self::applyTimeZone($settings, $input);
    }

    #[\Override]
    public function read(ShopSettings $settings): array
    {
        $account = $settings->payment()->bankAccount();

        return [
            'bankAccount' => $account?->formattedNumber(),
            'bic' => $account?->bic,
            'bankCode' => $account?->bankCode,
            'bankName' => $account?->bankName,
            'paymentTermDays' => $settings->payment()->paymentTermDays(),
            'paymentReferenceScheme' => $settings->payment()->paymentReferenceScheme(),
            'timeZone' => $settings->getGivenTimeZone(),
        ];
    }

    private function scheme(ShopSettingsInput $input): string
    {
        $alias = $input->value('paymentReferenceScheme');
        if (! \is_string($alias) || ! $this->paymentReferenceSchemes->has($alias)) {
            throw ShopSettingsInput::invalid('paymentReferenceScheme', 'payment_reference_scheme');
        }

        return $alias;
    }

    private static function termDays(ShopSettingsInput $input): int
    {
        $days = $input->integer('paymentTermDays');
        if ($days === null || $days < 0 || $days > PaymentDetails::MAX_TERM_DAYS) {
            throw ShopSettingsInput::invalid('paymentTermDays', 'payment_term');
        }

        return $days;
    }

    private static function applyTimeZone(ShopSettings $settings, ShopSettingsInput $input): void
    {
        if (! $input->has('timeZone')) {
            return;
        }
        $zone = $input->text('timeZone', 64);
        if ($zone !== null && ! \in_array($zone, \DateTimeZone::listIdentifiers(), true)) {
            throw ShopSettingsInput::invalid('timeZone', 'time_zone');
        }
        $settings->changeTimeZone($zone === null ? null : new \DateTimeZone($zone));
    }
}
