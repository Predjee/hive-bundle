<?php

declare(strict_types=1);

namespace Yiggle\Hive\Mate;

use Symfony\AI\Mate\Attribute\MateTool;
use Symfony\Component\Finder\Finder;

/**
 * @internal
 */
final readonly class ApiTools
{
    private const int MOST = 40;

    public function __construct(
        private string $modulesDir,
    ) {
    }

    /**
     * @param string $query Words of the name or the purpose, such as "stock" or "payment provider"; every word has to be in it
     * @return array{types: list<array{name: string, class: string, kind: string, says: string}>, more: int}
     */
    #[MateTool('hive-api-search', 'Find what Hive offers to code', 'Find the interfaces, attributes, events and base classes of Yiggle Hive a project may build on. What is not in this list is internal and can change in any release.')]
    public function search(string $query): array
    {
        $words = preg_split('/\s+/', mb_strtolower(trim($query)), flags: \PREG_SPLIT_NO_EMPTY) ?: [];
        $types = array_values(array_filter($this->types(), static fn (ApiType $type): bool => $type->answers($words)));

        return [
            'types' => array_map(static fn (ApiType $type): array => $type->summary(), \array_slice($types, 0, self::MOST)),
            'more' => max(0, \count($types) - self::MOST),
        ];
    }

    /**
     * @param string $name The short name or the full class name, such as "ConnectedStockInterface"
     * @return array{class: string, code: string}
     */
    #[MateTool('hive-api-read', 'Read a type of Hive', 'Read the code of one interface, attribute, event or base class of Yiggle Hive, with its method signatures and what they promise.')]
    public function read(string $name): array
    {
        foreach ($this->types() as $type) {
            if (\in_array(ltrim($name, '\\'), [$type->name, $type->class], true)) {
                return [
                    'class' => $type->class,
                    'code' => $type->code,
                ];
            }
        }

        throw new \InvalidArgumentException(\sprintf('"%s" is not a type a project may build on. Find one with hive-api-search.', $name));
    }

    /**
     * @return list<ApiType>
     */
    private function types(): array
    {
        $types = [];
        foreach (Finder::create()->files()->in($this->modulesDir . '/*/src')->name('*.php')->contains('@api')->sortByName() as $file) {
            $type = ApiType::of($file->getContents());
            if ($type instanceof ApiType) {
                $types[] = $type;
            }
        }

        return $types;
    }
}
