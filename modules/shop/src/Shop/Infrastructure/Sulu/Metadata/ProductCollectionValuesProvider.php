<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Metadata;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Shop\Application\Form\ProductLists;

/**
 * The categories and kinds of products.
 *
 * @internal
 */
final readonly class ProductCollectionValuesProvider
{
    public function __construct(
        private ProductLists $lists,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @return list<array{name: string, title: string}>
     */
    public function getValues(): array
    {
        $names = $this->lists->names($this->translator->getLocale());

        return array_map(static fn (string $key, string $name): array => [
            'name' => $key,
            'title' => $name,
        ], array_keys($names), array_values($names));
    }
}
