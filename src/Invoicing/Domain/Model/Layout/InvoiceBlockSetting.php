<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model\Layout;

/**
 * @internal
 */
final readonly class InvoiceBlockSetting
{
    /**
     * @param list<string|int> $choices the values a Choice setting allows
     */
    private function __construct(
        public string $name,
        public InvoiceBlockSettingKind $kind,
        public array $choices = [],
    ) {
    }

    /**
     * @param list<string|int> $values
     */
    public static function choice(string $name, array $values): self
    {
        return new self($name, InvoiceBlockSettingKind::Choice, $values);
    }

    public static function switch(string $name): self
    {
        return new self($name, InvoiceBlockSettingKind::Switch);
    }

    public static function text(string $name): self
    {
        return new self($name, InvoiceBlockSettingKind::Text);
    }

    public function accepts(mixed $value): bool
    {
        return match ($this->kind) {
            InvoiceBlockSettingKind::Choice => \in_array($value, $this->choices, true),
            InvoiceBlockSettingKind::Switch => \is_bool($value),
            InvoiceBlockSettingKind::Text => LocalizedText::accepts($value),
        };
    }
}
