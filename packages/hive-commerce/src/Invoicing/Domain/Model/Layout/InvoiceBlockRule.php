<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model\Layout;

/**
 * What a registered block allows, read from the block when a layout version is saved.
 *
 * @internal
 */
final readonly class InvoiceBlockRule
{
    /**
     * @var array<string, InvoiceBlockSetting>
     */
    private array $settings;

    /**
     * @param non-empty-list<InvoiceZone>  $allowedZones
     * @param list<InvoiceBlockSetting>    $settings
     */
    public function __construct(
        public string $block,
        public array $allowedZones,
        public bool $required,
        array $settings = [],
    ) {
        $this->settings = array_column(array_map(
            static fn (InvoiceBlockSetting $setting): array => [$setting->name, $setting],
            $settings,
        ), 1, 0);
    }

    public function allows(InvoiceZone $zone): bool
    {
        return \in_array($zone, $this->allowedZones, true);
    }

    /**
     * @param array<string, mixed> $settings
     *
     * @return list<string> the names of the settings that are unknown or hold a value the block does not allow
     */
    public function rejectedSettings(array $settings): array
    {
        $rejected = [];
        foreach ($settings as $name => $value) {
            $setting = $this->settings[$name] ?? null;
            if (! $setting instanceof InvoiceBlockSetting || ! $setting->accepts($value)) {
                $rejected[] = (string) $name;
            }
        }

        return $rejected;
    }
}
