<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\AttributeType;

/**
 * What one row of the value table holds, in the column of its storage kind.
 *
 * @api
 */
final readonly class StoredValue
{
    /**
     * @param string|int|bool|\DateTimeImmutable|array<array-key, mixed> $value
     */
    private function __construct(
        public StorageKind $kind,
        public string|int|bool|\DateTimeImmutable|array $value,
        public ?string $referenceKind = null,
    ) {
    }

    public static function string(string $value): self
    {
        if (mb_strlen($value) > 255) {
            throw new \InvalidArgumentException('A string value is at most 255 characters.');
        }

        return new self(StorageKind::String, $value);
    }

    public static function text(string $value): self
    {
        return new self(StorageKind::Text, $value);
    }

    public static function integer(int $value): self
    {
        return new self(StorageKind::Integer, $value);
    }

    public static function boolean(bool $value): self
    {
        return new self(StorageKind::Boolean, $value);
    }

    public static function date(\DateTimeImmutable $value): self
    {
        return new self(StorageKind::Date, $value->setTime(0, 0));
    }

    public static function dateTime(\DateTimeImmutable $value): self
    {
        return new self(StorageKind::DateTime, $value->setTimezone(new \DateTimeZone('UTC')));
    }

    public static function option(string $optionId): self
    {
        return new self(StorageKind::Option, $optionId);
    }

    public static function reference(string $kind, string $id): self
    {
        if (preg_match('/^[a-z_]{1,30}$/D', $kind) !== 1 || $id === '' || \strlen($id) > 36) {
            throw new \InvalidArgumentException('A reference names its kind in lowercase letters and an id of at most 36 characters.');
        }

        return new self(StorageKind::Reference, $id, $kind);
    }

    /**
     * @param array<array-key, mixed> $value
     */
    public static function structured(array $value): self
    {
        return new self(StorageKind::Structured, $value);
    }

    public function asString(): string
    {
        return \is_string($this->value) ? $this->value : throw $this->wrongKind('string');
    }

    public function asInteger(): int
    {
        return \is_int($this->value) ? $this->value : throw $this->wrongKind('integer');
    }

    public function asBoolean(): bool
    {
        return \is_bool($this->value) ? $this->value : throw $this->wrongKind('boolean');
    }

    public function asDate(): \DateTimeImmutable
    {
        return $this->value instanceof \DateTimeImmutable ? $this->value : throw $this->wrongKind('date');
    }

    /**
     * @return array<array-key, mixed>
     */
    public function asArray(): array
    {
        return \is_array($this->value) ? $this->value : throw $this->wrongKind('structured');
    }

    private function wrongKind(string $expected): \LogicException
    {
        return new \LogicException(\sprintf('A %s value was read as %s.', $this->kind->value, $expected));
    }
}
