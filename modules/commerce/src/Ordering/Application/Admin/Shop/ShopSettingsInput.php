<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Admin\Shop;

/**
 * The submitted settings as the section mappers read them: a missing key keeps the stored value, and text is trimmed,
 * free of control characters and within its length.
 *
 * @internal
 */
final readonly class ShopSettingsInput
{
    private const string ERROR = 'yiggle_hive.commerce.shop_settings.errors.';

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(
        private array $data,
    ) {
    }

    public static function invalid(string $property, string $error): InvalidShopSettings
    {
        return InvalidShopSettings::for($property, self::ERROR . $error);
    }

    public function has(string $property): bool
    {
        return \array_key_exists($property, $this->data);
    }

    /**
     * @param list<string> $properties
     */
    public function hasAny(array $properties): bool
    {
        return array_intersect_key($this->data, array_flip($properties)) !== [];
    }

    public function value(string $property): mixed
    {
        return $this->data[$property] ?? null;
    }

    public function textOr(string $property, int $limit, ?string $stored): ?string
    {
        return $this->has($property) ? $this->text($property, $limit) : $stored;
    }

    public function text(string $property, int $limit): ?string
    {
        $value = $this->value($property);
        if ($value === null) {
            return null;
        }
        if (! \is_string($value) || preg_match('/[\x00-\x1F\x7F]/', $value) === 1 || mb_strlen(trim($value)) > $limit) {
            throw self::invalid($property, 'text');
        }
        $value = trim($value);

        return $value === '' ? null : $value;
    }

    public function string(string $property): string
    {
        $value = $this->value($property);

        return \is_string($value) ? $value : '';
    }

    public function integer(string $property): ?int
    {
        $value = $this->value($property);
        if (\is_int($value)) {
            return $value;
        }

        return \is_string($value) && preg_match('/^\d{1,4}$/', $value) === 1 ? (int) $value : null;
    }
}
