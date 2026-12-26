<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Infrastructure\Mollie;

use Mollie\Api\Http\Data\Money;
use Mollie\Api\Http\Requests\CreatePaymentRequest;
use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Payment\Application\PaymentDescription;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPaymentInterface;
use Yiggle\Hive\Shared\Domain\Money\Currency;

/**
 * The payment to ask Mollie for: first with what was bought and by whom, then without, as an ordinary payment never
 * fails on those details.
 *
 * @internal
 */
final readonly class MolliePaymentRequests
{
    /**
     * Mollie refuses a language it does not know.
     */
    private const array LOCALES = [
        'ca' => 'ca_ES',
        'da' => 'da_DK',
        'de' => 'de_DE',
        'en' => 'en_GB',
        'es' => 'es_ES',
        'fi' => 'fi_FI',
        'fr' => 'fr_FR',
        'hu' => 'hu_HU',
        'is' => 'is_IS',
        'it' => 'it_IT',
        'lt' => 'lt_LT',
        'lv' => 'lv_LV',
        'nb' => 'nb_NO',
        'nl' => 'nl_NL',
        'pl' => 'pl_PL',
        'pt' => 'pt_PT',
        'sv' => 'sv_SE',
    ];

    public function __construct(
        private PaymentDescription $description,
        private ?MollieOrderDetails $details = null,
        private ?FormLocaleInterface $locale = null,
    ) {
    }

    /**
     * @return non-empty-list<CreatePaymentRequest> to try in this order
     */
    public function for(SubmissionPaymentInterface $payment, string $redirectUrl, string $webhookUrl): array
    {
        $details = $this->details?->of($payment->getSubmission(), $payment->getAmountMinor());
        $plain = $this->request($payment, $redirectUrl, $webhookUrl, null);

        return $details === null ? [$plain] : [$this->request($payment, $redirectUrl, $webhookUrl, $details), $plain];
    }

    /**
     * @param array{lines: \Mollie\Api\Http\Data\DataCollection<\Mollie\Api\Http\Data\OrderLine>, billing: \Mollie\Api\Http\Data\Address, shipping: ?\Mollie\Api\Http\Data\Address}|null $details
     */
    private function request(SubmissionPaymentInterface $payment, string $redirectUrl, string $webhookUrl, ?array $details): CreatePaymentRequest
    {
        $submission = $payment->getSubmission();
        $currency = $payment->getCurrency();

        return new CreatePaymentRequest(
            description: $this->description->for($submission),
            amount: new Money(currency: $currency, value: Currency::of($currency)->toDecimal($payment->getAmountMinor())),
            redirectUrl: $redirectUrl,
            webhookUrl: $webhookUrl,
            lines: $details['lines'] ?? null,
            billingAddress: $details['billing'] ?? null,
            shippingAddress: $details['shipping'] ?? null,
            locale: self::LOCALES[substr((string) $this->locale?->of($submission->getForm()), 0, 2)] ?? null,
            metadata: [
                'submission_uuid' => $submission->getUuid(),
                'created_at' => $submission->getCreatedAt()->format(\DateTimeInterface::ATOM),
            ],
        );
    }
}
