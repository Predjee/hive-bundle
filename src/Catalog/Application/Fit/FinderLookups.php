<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Fit;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * Asks the lookups of a property, and goes on without one that breaks.
 *
 * @internal
 */
final readonly class FinderLookups
{
    private const int LONGEST = 100;

    /**
     * @param iterable<FinderLookupInterface> $lookups
     */
    public function __construct(
        #[AutowireIterator(FinderLookupInterface::class)]
        private iterable $lookups,
        private ProductRepositoryInterface $products,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @return array{found: FoundByLookup|null, fields: list<array{key: string, label: string, sent: string, failed: bool}>}
     */
    public function ask(string $code, FinderRequest $request, string $locale): array
    {
        $found = null;
        $fields = [];
        foreach ($this->lookups as $lookup) {
            if ($lookup->property() !== $code) {
                continue;
            }
            $sent = $request->lookups[$lookup::key()] ?? '';
            $sent = \is_string($sent) ? mb_substr(trim($sent), 0, self::LONGEST) : '';
            $answer = $sent === '' ? null : $this->find($lookup, $sent, $locale);
            $found ??= $answer;
            $fields[] = [
                'key' => $lookup::key(),
                'label' => $lookup->label($locale),
                'sent' => $sent,
                'failed' => $sent !== '' && $answer === null,
            ];
        }

        return [
            'found' => $found,
            'fields' => $fields,
        ];
    }

    public function productId(?FoundByLookup $found): ?string
    {
        return $found?->articleNumber === null ? null : $this->products->itemsBySku([$found->articleNumber])[mb_strtolower($found->articleNumber)]['productId'] ?? null;
    }

    private function find(FinderLookupInterface $lookup, string $text, string $locale): ?FoundByLookup
    {
        try {
            return $lookup->find($text, $locale);
        } catch (\Throwable $broken) {
            $this->logger->error('The lookup "{lookup}" of a finder failed; the visitor answers the questions instead.', [
                'lookup' => $lookup::key(),
                'exception' => $broken,
            ]);

            return null;
        }
    }
}
