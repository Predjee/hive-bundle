<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model\Layout;

/**
 * What a layout version stores: the body mode, the style and the blocks per zone in the editor's order. Only the
 * shape is checked here; the block rules need the registered blocks and run when a version is saved.
 *
 * @internal
 * @phpstan-type DefinitionArray array{
 *     bodyMode: string,
 *     style: array{footerText: array<string, string>},
 *     zones: array<string, list<array{block: string, settings: array<string, mixed>}>>,
 * }
 */
final readonly class InvoiceLayoutDefinition
{
    /**
     * @param array<value-of<InvoiceZone>, list<InvoiceBlockPlacement>> $zones
     */
    private function __construct(
        public InvoiceBodyMode $bodyMode,
        public InvoiceStyle $style,
        private array $zones,
    ) {
    }

    /**
     * @param array<value-of<InvoiceZone>, list<InvoiceBlockPlacement>> $zones
     */
    public static function of(InvoiceBodyMode $bodyMode, InvoiceStyle $style, array $zones): self
    {
        return new self($bodyMode, $style, self::inZoneOrder($zones));
    }

    /**
     * @param array<mixed> $definition
     */
    public static function fromArray(array $definition): self
    {
        $violations = [];
        $bodyMode = \is_string($definition['bodyMode'] ?? null) ? InvoiceBodyMode::tryFrom($definition['bodyMode']) : null;
        if (! $bodyMode instanceof InvoiceBodyMode) {
            $violations[] = new InvoiceLayoutViolation('bodyMode', InvoiceLayoutViolation::BODY_MODE);
        }
        $style = null;
        try {
            $style = InvoiceStyle::fromArray(\is_array($definition['style'] ?? null) ? $definition['style'] : []);
        } catch (InvalidInvoiceLayout $invalid) {
            $violations = [...$violations, ...$invalid->violations];
        }
        $zones = self::zonesFrom($definition['zones'] ?? null, $violations);
        if ($violations !== [] || ! $bodyMode instanceof InvoiceBodyMode || ! $style instanceof InvoiceStyle) {
            throw new InvalidInvoiceLayout($violations !== [] ? $violations : [new InvoiceLayoutViolation('', InvoiceLayoutViolation::DEFINITION)]);
        }

        return new self($bodyMode, $style, $zones);
    }

    /**
     * @return list<InvoiceBlockPlacement>
     */
    public function placementsIn(InvoiceZone $zone): array
    {
        return $this->zones[$zone->value] ?? [];
    }

    /**
     * @return list<string>
     */
    public function blockKeys(): array
    {
        $keys = [];
        foreach ($this->zones as $placements) {
            foreach ($placements as $placement) {
                $keys[] = $placement->block;
            }
        }

        return array_values(array_unique($keys));
    }

    /**
     * In zone order with sorted settings, so the same layout always gives the same JSON and hash.
     *
     * @return DefinitionArray
     */
    public function toArray(): array
    {
        return [
            'bodyMode' => $this->bodyMode->value,
            'style' => $this->style->toArray(),
            'zones' => array_map(
                static fn (array $placements): array => array_map(
                    static fn (InvoiceBlockPlacement $placement): array => $placement->toArray(),
                    $placements,
                ),
                $this->zones,
            ),
        ];
    }

    /**
     * @param list<InvoiceLayoutViolation> $violations
     *
     * @return array<value-of<InvoiceZone>, list<InvoiceBlockPlacement>>
     */
    private static function zonesFrom(mixed $zones, array &$violations): array
    {
        if (! \is_array($zones)) {
            $violations[] = new InvoiceLayoutViolation('zones', InvoiceLayoutViolation::DEFINITION);

            return [];
        }
        $byZone = [];
        foreach ($zones as $name => $placements) {
            $zone = \is_string($name) ? InvoiceZone::tryFrom($name) : null;
            if (! $zone instanceof InvoiceZone || ! \is_array($placements) || ! array_is_list($placements)) {
                $violations[] = new InvoiceLayoutViolation('zones.' . $name, InvoiceLayoutViolation::DEFINITION);

                continue;
            }
            $byZone[$zone->value] = self::placementsFrom($zone, $placements, $violations);
        }

        return self::inZoneOrder($byZone);
    }

    /**
     * A block key with settings by name; null for anything else.
     */
    private static function placement(mixed $placement): ?InvoiceBlockPlacement
    {
        $block = \is_array($placement) ? ($placement['block'] ?? null) : null;
        $settings = \is_array($placement) ? ($placement['settings'] ?? []) : null;
        if (! \is_string($block) || $block === '' || ! \is_array($settings) || ($settings !== [] && array_is_list($settings))) {
            return null;
        }

        /** @var array<string, mixed> $settings */
        return new InvoiceBlockPlacement($block, $settings);
    }

    /**
     * @param list<mixed>                  $placements
     * @param list<InvoiceLayoutViolation> $violations
     *
     * @return list<InvoiceBlockPlacement>
     */
    private static function placementsFrom(InvoiceZone $zone, array $placements, array &$violations): array
    {
        $valid = [];
        foreach ($placements as $index => $placement) {
            $block = self::placement($placement);
            if ($block === null) {
                $violations[] = new InvoiceLayoutViolation(\sprintf('zones.%s.%d', $zone->value, $index), InvoiceLayoutViolation::DEFINITION);

                continue;
            }
            $valid[] = $block;
        }

        return $valid;
    }

    /**
     * @param array<value-of<InvoiceZone>, list<InvoiceBlockPlacement>> $zones
     *
     * @return array<value-of<InvoiceZone>, list<InvoiceBlockPlacement>>
     */
    private static function inZoneOrder(array $zones): array
    {
        $ordered = [];
        foreach (InvoiceZone::cases() as $zone) {
            if (($zones[$zone->value] ?? []) !== []) {
                $ordered[$zone->value] = array_values($zones[$zone->value]);
            }
        }

        return $ordered;
    }
}
