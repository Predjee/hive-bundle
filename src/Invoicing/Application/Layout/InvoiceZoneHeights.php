<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Layout;

use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutDefinition;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceZone;

/**
 * Zones of a fixed height whose blocks likely take more room than the page gives them. A warning, never a refusal: the
 * estimate is a rule of thumb, and the content of an invoice decides in the end.
 *
 * @internal
 */
final readonly class InvoiceZoneHeights
{
    /**
     * A line of footer text at 8pt.
     */
    private const int FOOTER_TEXT_LINE = 4;

    public function __construct(
        private InvoiceBlockRegistry $blocks,
    ) {
    }

    /**
     * @return list<array{zone: string, estimated: int, available: int}>
     */
    public function overflowing(InvoiceLayoutDefinition $definition): array
    {
        $warnings = [];
        foreach (InvoiceZone::cases() as $zone) {
            $available = $zone->heightInMillimetres();
            if ($available === null) {
                continue;
            }
            $estimated = $this->estimate($definition, $zone);
            if ($estimated > $available) {
                $warnings[] = [
                    'zone' => $zone->value,
                    'estimated' => $estimated,
                    'available' => $available,
                ];
            }
        }

        return $warnings;
    }

    private function estimate(InvoiceLayoutDefinition $definition, InvoiceZone $zone): int
    {
        $height = 0;
        foreach ($definition->placementsIn($zone) as $placement) {
            $height += $this->blocks->get($placement->block)?->estimatedHeight($zone, $placement->settings) ?? 0;
        }
        $texts = $definition->style->footerText->texts;
        if ($zone !== InvoiceZone::Footer || $texts === []) {
            return $height;
        }

        return $height + self::FOOTER_TEXT_LINE * max(array_map(static fn (string $text): int => substr_count(trim($text), "\n") + 1, $texts));
    }
}
