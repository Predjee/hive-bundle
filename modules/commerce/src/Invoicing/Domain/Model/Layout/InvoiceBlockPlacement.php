<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model\Layout;

/**
 * @internal
 */
final readonly class InvoiceBlockPlacement
{
    /**
     * @param array<string, mixed> $settings checked against the block's own settings when a version is saved
     */
    public function __construct(
        public string $block,
        public array $settings = [],
    ) {
    }

    /**
     * @return array{block: string, settings: array<string, mixed>}
     */
    public function toArray(): array
    {
        $settings = $this->settings;
        ksort($settings);

        return [
            'block' => $this->block,
            'settings' => $settings,
        ];
    }
}
