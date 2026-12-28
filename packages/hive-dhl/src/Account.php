<?php

declare(strict_types=1);

namespace Yiggle\HiveDhl;

/**
 * The contract with DHL. In the sandbox it is the one DHL publishes for everybody, so a key is enough to try.
 *
 * @internal
 */
final readonly class Account
{
    private const string SANDBOX_USER = 'user-valid';

    /**
     * Public, in the documentation of DHL.
     */
    private const string SANDBOX_PASSWORD = 'SandboxPasswort2023!';

    private const string SANDBOX_NUMBER = '3333333333';

    /**
     * @param array<string, string> $products        the participation of each, by code
     * @param array<string, string> $returnReceivers by country, ISO 3166-1 alpha-2
     */
    private function __construct(
        #[\SensitiveParameter]
        public string $key,
        public string $username,
        #[\SensitiveParameter]
        public string $password,
        public string $number,
        public array $products,
        public array $returnReceivers,
        public bool $isSandbox,
    ) {
    }

    /**
     * @param array<string, string> $products
     * @param array<string, string> $returnReceivers
     */
    public static function of(#[\SensitiveParameter] string $key, bool $isSandbox, string $username, #[\SensitiveParameter] string $password, string $number, array $products, array $returnReceivers): self
    {
        return $isSandbox
            ? new self($key, self::SANDBOX_USER, self::SANDBOX_PASSWORD, self::SANDBOX_NUMBER, $products, [
                'DE' => 'deu',
            ] + $returnReceivers, true)
            : new self($key, $username, $password, $number, $products, $returnReceivers, false);
    }

    public function billingNumber(Product $product): string
    {
        return $this->number . $product->procedure() . ($this->products[$product->value] ?? '01');
    }

    /**
     * @return list<Product>
     */
    public function products(): array
    {
        return array_values(array_filter(Product::cases(), fn (Product $product): bool => isset($this->products[$product->value])));
    }
}
