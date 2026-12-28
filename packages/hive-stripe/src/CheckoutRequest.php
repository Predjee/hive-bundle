<?php

declare(strict_types=1);

namespace Yiggle\HiveStripe;

use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\SubmissionSenderInterface;
use Yiggle\Hive\Payment\Application\PaymentDescription;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPaymentInterface;

/**
 * What the customer sees at Stripe: one amount with what it is for. Discounts, VAT and delivery are on the page of the site already.
 *
 * @internal
 */
final readonly class CheckoutRequest
{
    /**
     * Stripe refuses a language it does not know; the others it takes from the browser.
     */
    private const array LOCALES = ['bg', 'cs', 'da', 'de', 'el', 'en', 'es', 'et', 'fi', 'fr', 'hr', 'hu', 'id', 'it', 'ja', 'ko', 'lt', 'lv', 'ms', 'mt', 'nb', 'nl', 'pl', 'pt', 'ro', 'ru', 'sk', 'sl', 'sv', 'th', 'tr', 'vi', 'zh'];

    public function __construct(
        private PaymentDescription $description,
        private FormLocaleInterface $locale,
        private SubmissionSenderInterface $sender,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function for(SubmissionPaymentInterface $payment, string $returnUrl, string $cancelUrl): array
    {
        $submission = $payment->getSubmission();
        $description = $this->description->for($submission);
        $language = substr((string) $this->locale->of($submission->getForm()), 0, 2);

        $email = filter_var($this->sender->emailOf($submission), \FILTER_VALIDATE_EMAIL);

        return [
            'mode' => 'payment',
            // Stripe refuses the whole payment for an address it does not take.
            ...$email === false ? [] : [
                'customer_email' => $email,
            ],
            'success_url' => $returnUrl,
            'cancel_url' => $cancelUrl,
            'client_reference_id' => $submission->getUuid(),
            'locale' => \in_array($language, self::LOCALES, true) ? $language : 'auto',
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => strtolower($payment->getCurrency()),
                    'unit_amount' => StripeAmount::of($payment->getAmountMinor(), $payment->getCurrency()),
                    'product_data' => [
                        'name' => $description,
                    ],
                ],
            ]],
            'payment_intent_data' => [
                'description' => $description,
                'metadata' => [
                    'submission' => $submission->getUuid(),
                ],
            ],
        ];
    }
}
