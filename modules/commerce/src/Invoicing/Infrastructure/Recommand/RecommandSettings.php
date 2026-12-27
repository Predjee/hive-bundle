<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Infrastructure\Recommand;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * The keys of the Recommand team and the company that sends.
 *
 * @internal
 */
final readonly class RecommandSettings
{
    public string $apiKey;

    public string $apiSecret;

    public string $companyId;

    private string $webhookSecret;

    /**
     * A setting read from an environment variable that is not set arrives as null, and counts as empty.
     */
    public function __construct(
        #[Autowire(param: 'yiggle_hive.commerce.invoices.peppol.recommand.base_url')]
        public string $baseUrl,
        #[Autowire(param: 'yiggle_hive.commerce.invoices.peppol.recommand.api_key')]
        ?string $apiKey,
        #[Autowire(param: 'yiggle_hive.commerce.invoices.peppol.recommand.api_secret')]
        #[\SensitiveParameter]
        ?string $apiSecret,
        #[Autowire(param: 'yiggle_hive.commerce.invoices.peppol.recommand.company_id')]
        ?string $companyId,
        #[Autowire(param: 'yiggle_hive.commerce.invoices.peppol.recommand.webhook_secret')]
        #[\SensitiveParameter]
        ?string $webhookSecret,
    ) {
        $this->apiKey = $apiKey ?? '';
        $this->apiSecret = $apiSecret ?? '';
        $this->companyId = $companyId ?? '';
        $this->webhookSecret = $webhookSecret ?? '';
    }

    /**
     * Without a webhook secret no webhook is trusted; the scheduled reconciliation still asks for the status.
     */
    public function signs(string $body, string $signature): bool
    {
        return $this->webhookSecret !== ''
            && hash_equals('sha256=' . hash_hmac('sha256', $body, $this->webhookSecret), $signature);
    }

    /**
     * The keys go with every request, so never over plain HTTP.
     */
    public function isEncrypted(): bool
    {
        return str_starts_with(strtolower(trim($this->baseUrl)), 'https://');
    }

    /**
     * @return list<string> the names of the settings that are empty
     */
    public function missing(): array
    {
        return array_keys(array_filter([
            'api_key' => $this->apiKey,
            'api_secret' => $this->apiSecret,
            'company_id' => $this->companyId,
        ], static fn (string $value): bool => trim($value) === ''));
    }
}
