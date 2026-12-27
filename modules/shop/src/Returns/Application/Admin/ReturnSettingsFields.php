<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application\Admin;

use Yiggle\Hive\Returns\Domain\Model\ReturnSettings;
use Yiggle\Hive\Returns\Domain\ReturnAddress;
use Yiggle\Hive\Returns\Domain\ReturnRefused;
use Yiggle\Hive\Shared\Domain\WholeNumber;
use Yiggle\Hive\Shop\Application\Shipping\ShippingServices;

/**
 * The settings as the form of the admin has them.
 *
 * @internal
 */
final readonly class ReturnSettingsFields
{
    private const int MAX_LENGTH = 255;

    public function __construct(
        private ShippingServices $services,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function read(ReturnSettings $settings, string $locale): array
    {
        $address = $settings->getAddress();
        return [
            'days' => $settings->getDays(),
            'onSite' => $settings->isOnSite(),
            'label' => $settings->getLabel()?->key() ?? ReturnsAdminKeys::LABEL_BY_CUSTOMER,
            'otherAddress' => $address !== null,
            'name' => $address?->name,
            'street' => $address?->street,
            'postalCode' => $address?->postalCode,
            'city' => $address?->city,
            'instructions' => $settings->getInstructions()->in($locale),
        ];
    }

    /**
     * @param array<string, mixed> $values
     *
     * @throws ReturnRefused
     */
    public function write(ReturnSettings $settings, array $values, string $locale): void
    {
        $settings->allow(WholeNumber::of($values['days'] ?? null) ?? ReturnSettings::DAYS, ($values['onSite'] ?? false) === true);
        $settings->tell(($values['otherAddress'] ?? false) === true ? self::address($values) : null, $settings->getInstructions()->withText($locale, self::text($values, 'instructions', ReturnSettings::MAX_INSTRUCTIONS_LENGTH), ReturnSettings::MAX_INSTRUCTIONS_LENGTH));
        $key = self::text($values, 'label');
        // While a service does not answer, the choice that was there stays.
        if ($key !== $settings->getLabel()?->key()) {
            $settings->label($this->services->chosenForReturn($key));
        }
    }

    /**
     * @param array<string, mixed> $values
     *
     * @throws ReturnRefused when a part of it is missing
     */
    private static function address(array $values): ReturnAddress
    {
        $parts = array_map(static fn (string $name): string => self::text($values, $name), ['name', 'street', 'postalCode', 'city']);

        return \in_array('', $parts, true) ? throw ReturnRefused::noAddress() : new ReturnAddress(...$parts);
    }

    /**
     * @param array<string, mixed> $values
     */
    private static function text(array $values, string $name, int $length = self::MAX_LENGTH): string
    {
        $value = $values[$name] ?? null;

        return \is_string($value) ? mb_substr(trim($value), 0, $length) : '';
    }
}
