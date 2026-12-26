<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Transfer;

use Yiggle\Hive\Catalog\Application\Admin\OfferedChoices;
use Yiggle\Hive\Catalog\Application\Job\ItemRefused;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeRepositoryInterface;

/**
 * Choices in a file: read by their code or by their name in any language, as people type them.
 *
 * @internal
 */
final readonly class ChoiceCells
{
    public function __construct(
        private AttributeRepositoryInterface $attributes,
        private OfferedChoices $choices,
    ) {
    }

    /**
     * @param array<string, string>         $cells
     * @param array<string, TransferColumn> $columns
     * @param string|null                   $newIn the language of the names that become new choices, null to refuse those
     *
     * @return array<string, string> the cells, with ids where they choose
     *
     * @throws ItemRefused
     */
    public function resolve(array $cells, array $columns, ?string $newIn): array
    {
        $choosing = array_filter($columns, static fn (TransferColumn $column): bool => $column->shape->choosable);
        foreach (array_intersect_key($choosing, array_filter($cells, static fn (string $cell): bool => trim($cell) !== '')) as $key => $column) {
            $attribute = $this->attributes->getByCode((string) $column->property);
            $names = $column->shape->multiple ? CellCodec::list($cells[$key]) : [trim($cells[$key])];
            if ($attribute !== null) {
                $cells[$key] = implode(CellCodec::SEPARATOR, array_map(fn (string $name): string => $this->id($attribute, $column, $name, $newIn), $names));
            }
        }

        return $cells;
    }

    private function id(Attribute $attribute, TransferColumn $column, string $name, ?string $newIn): string
    {
        $choice = $newIn === null ? $this->choices->find($attribute, $name) : $this->choices->offer($attribute, $name, $newIn);

        return $choice?->getId() ?? throw new ItemRefused('yiggle_hive.catalog.transfer.error.unknown_choice', [
            '{choice}' => $name,
            '{column}' => $column->label,
        ]);
    }
}
