<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Infrastructure\Mollie;

use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Yiggle\Hive\Submission\Application\Security\ReturnUrlServiceInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Where Mollie sends the customer back to, and where it reports the payment.
 *
 * @internal
 */
final readonly class MolliePaymentUrls
{
    private const string WEBHOOK_ROUTE = 'hive_payment_webhook';

    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
        private ReturnUrlServiceInterface $returnUrlService,
        private ?string $webhookUrlBase = null,
    ) {
    }

    /**
     * Null without a page to return to.
     */
    public function redirect(SubmissionInterface $submission): ?string
    {
        $returnUrl = $submission->getReturnUrl();
        if (! $returnUrl) {
            return null;
        }

        return $this->returnUrlService->buildSignedFinalUrl($returnUrl, $submission->getUuid(), $submission->getForm()->getUuid());
    }

    /**
     * Null on localhost without a configured base, as Mollie cannot reach it there.
     */
    public function webhook(): ?string
    {
        $parameters = [
            'provider' => MollieProvider::ALIAS,
        ];
        if ($this->webhookUrlBase) {
            return rtrim($this->webhookUrlBase, '/') . $this->urlGenerator->generate(self::WEBHOOK_ROUTE, $parameters, UrlGeneratorInterface::ABSOLUTE_PATH);
        }

        $absolute = $this->urlGenerator->generate(self::WEBHOOK_ROUTE, $parameters, UrlGeneratorInterface::ABSOLUTE_URL);

        return str_contains($absolute, 'localhost') ? null : $absolute;
    }
}
