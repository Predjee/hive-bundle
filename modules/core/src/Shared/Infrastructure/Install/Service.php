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

    case MyParcel = 'myparcel';

    case Dhl = 'dhl';

    public function label(): string
    {
        return match ($this) {
            self::Mollie => 'Mollie',
            self::Stripe => 'Stripe',
            self::Sendcloud => 'Sendcloud',
            self::MyParcel => 'MyParcel',
            self::Dhl => 'DHL Paket',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::Mollie => 'iDEAL, cards, Bancontact, PayPal and more',
            self::Stripe => 'cards, wallets, iDEAL, SEPA and more, worldwide',
            self::Sendcloud => 'PostNL, DHL, DPD, UPS and more, with one contract',
            self::MyParcel => 'for a shop in the Netherlands',
            self::Dhl => 'for a shop in Germany, with a contract of its own',
        };
    }

    /**
     * What it works for, which comes along with it.
     */
    public function module(): Module
    {
        return match ($this) {
            self::Mollie, self::Stripe => Module::Commerce,
            self::Sendcloud, self::MyParcel, self::Dhl => Module::Shop,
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
            self::MyParcel => 'yiggle/hive-myparcel',
            self::Dhl => 'yiggle/hive-dhl',
        };
    }

    /**
     * What to ask Composer for. Our own packages come with the same tag as the bundle, and a site takes a release candidate only when it is asked for.
     *
     * @param string|null $version of the bundle
     */
    public function requirement(?string $version): string
    {
        if (! str_starts_with($this->package(), 'yiggle/') || preg_match('/(alpha|beta|RC|dev)/i', (string) $version, $stability) !== 1) {
            return $this->package();
        }
        $from = preg_match('/(?:^|\s)v?(\d+\.\d+)\./', (string) $version, $number) === 1 ? '^' . $number[1] : '';

        return \sprintf('%s:%s@%s', $this->package(), $from, $stability[1]);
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
            self::MyParcel => 'Yiggle\HiveMyParcel\HiveMyParcelBundle',
            self::Dhl => 'Yiggle\HiveDhl\HiveDhlBundle',
        };
    }

    /**
     * Some call nothing on the site.
     */
    public function hasRoutes(): bool
    {
        return ! \in_array($this, [self::MyParcel, self::Dhl], true);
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
            self::MyParcel => [
                'MYPARCEL_API_KEY' => 'key',
            ],
            self::Dhl => [
                'DHL_API_KEY' => 'key',
                'DHL_USERNAME' => 'username',
                'DHL_PASSWORD' => 'password',
                'DHL_ACCOUNT_NUMBER' => 'account_number',
            ],
        };
    }

    public function nextStep(): string
    {
        $variables = implode(' and ', array_keys($this->environment()));

        return match ($this) {
            self::Mollie => \sprintf('Set %s in .env.local, a test_ key to begin with', $variables),
            self::Stripe => \sprintf('Set %s in .env.local, and choose Stripe under Shop > Checkout > Payment or on the payment tab of a form', $variables),
            self::Sendcloud, self::MyParcel => \sprintf('Set %s in .env.local, and choose at Label and tracking under Shop > Delivery how each method is sent', $variables),
            self::Dhl => \sprintf('Set %s in .env.local, or only the first with hive_dhl.sandbox on to try; then choose at Label and tracking under Shop > Delivery how each method is sent', $variables),
        };
    }
}
