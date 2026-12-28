<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Install;

/**
 * An outside service with a package of its own, that somebody can tick. A new one is a case here.
 *
 * @internal
 */
enum Service: string
{
    case Mollie = 'mollie';

    case Stripe = 'stripe';

    case Sendcloud = 'sendcloud';

    public function label(): string
    {
        return match ($this) {
            self::Mollie => 'Mollie',
            self::Stripe => 'Stripe',
            self::Sendcloud => 'Sendcloud: PostNL, DHL, DPD, UPS and more',
        };
    }

    /**
     * What it works for, which comes along with it.
     */
    public function module(): Module
    {
        return match ($this) {
            self::Mollie, self::Stripe => Module::Commerce,
            self::Sendcloud => Module::Shop,
        };
    }

    public static function question(Module $module): string
    {
        return match ($module) {
            Module::Shop => 'Who makes your shipping labels?',
            default => 'Who takes your payments?',
        };
    }

    /**
     * @return list<self>
     */
    public static function ofModule(Module $module): array
    {
        return array_values(array_filter(self::cases(), static fn (self $service): bool => $service->module() === $module));
    }

    public function package(): string
    {
        return match ($this) {
            self::Mollie => 'mollie/mollie-api-php',
            self::Stripe => 'yiggle/hive-stripe',
            self::Sendcloud => 'yiggle/hive-sendcloud',
        };
    }

    /**
     * Null when the bundle itself works with the package.
     */
    public function bundle(): ?string
    {
        return match ($this) {
            self::Mollie => null,
            self::Stripe => 'Yiggle\HiveStripe\HiveStripeBundle',
            self::Sendcloud => 'Yiggle\HiveSendcloud\HiveSendcloudBundle',
        };
    }

    /**
     * @return array<string, string> the option each environment variable fills, by variable
     */
    public function environment(): array
    {
        return match ($this) {
            self::Mollie => [
                'YIGGLE_HIVE_MOLLIE_API_KEY' => 'api_key',
            ],
            self::Stripe => [
                'STRIPE_SECRET_KEY' => 'key',
                'STRIPE_WEBHOOK_SECRET' => 'webhook_secret',
            ],
            self::Sendcloud => [
                'SENDCLOUD_KEY' => 'key',
                'SENDCLOUD_SECRET' => 'secret',
            ],
        };
    }

    public function nextStep(): string
    {
        $variables = implode(' and ', array_keys($this->environment()));

        return match ($this) {
            self::Mollie => \sprintf('Set %s in .env.local, a test_ key to begin with', $variables),
            self::Stripe => \sprintf('Set %s in .env.local, and choose Stripe under Shop > Checkout > Payment or on the payment tab of a form', $variables),
            self::Sendcloud => \sprintf('Set %s in .env.local, and choose at Label and tracking under Shop > Delivery how each method is sent', $variables),
        };
    }
}
