<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin;

use Yiggle\Hive\Form\Application\Validation\InvalidFormDefinition;
use Yiggle\Hive\Form\Domain\Condition\ConditionSet;

/**
 * Errors name the owner.
 *
 * @internal
 */
final readonly class AdminConditionParser
{
    /**
     * @param array<string, mixed>|null $data
     */
    public function parse(?array $data, string $owner): ?ConditionSet
    {
        if ($data === null || ($data['rules'] ?? []) === []) {
            return null;
        }

        try {
            return ConditionSet::fromArray($data);
        } catch (\InvalidArgumentException $exception) {
            throw new InvalidFormDefinition(sprintf('The visibility rule of "%s" is incomplete or invalid.', $owner), previous: $exception);
        }
    }

    /**
     * Empty ones are dropped.
     *
     * @param array<string, mixed> $config
     * @return array<string, mixed>
     */
    public function configWithConditions(array $config, string $owner): array
    {
        foreach (['rowFields', 'options'] as $key) {
            if (\is_array($config[$key] ?? null)) {
                $config[$key] = $this->itemsWithConditions($config[$key], $owner);
            }
        }

        return $config;
    }

    /**
     * @param array<mixed> $items row fields or options
     *
     * @return array<mixed>
     */
    private function itemsWithConditions(array $items, string $owner): array
    {
        foreach ($items as $index => $item) {
            if (\is_array($item)) {
                $items[$index] = $this->itemWithConditions($item, self::itemOwner($owner, $item, $index));
            }
        }

        return $items;
    }

    /**
     * How a problem names the row field or option: by its label, name or value, else its position.
     *
     * @param array<mixed> $item
     */
    private static function itemOwner(string $owner, array $item, int|string $index): string
    {
        return \sprintf('%s / %s', $owner, (string) ($item['label'] ?? $item['name'] ?? $item['value'] ?? $index));
    }

    /**
     * A row field or option with its own conditions parsed, and those of what it holds.
     *
     * @param array<mixed> $item
     *
     * @return array<mixed>
     */
    private function itemWithConditions(array $item, string $owner): array
    {
        /** @var array<string, mixed> $item */
        $item = $this->configWithConditions($item, $owner);
        $conditions = $this->parse(\is_array($item['conditions'] ?? null) ? $item['conditions'] : null, $owner);
        if ($conditions === null) {
            unset($item['conditions']);

            return $item;
        }
        $item['conditions'] = $conditions->toArray();

        return $item;
    }
}
