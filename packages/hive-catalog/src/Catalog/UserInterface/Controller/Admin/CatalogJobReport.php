<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Admin;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Admin\ProductListFilter;
use Yiggle\Hive\Catalog\Application\Admin\ProductListQueryInterface;
use Yiggle\Hive\Catalog\Domain\Model\CatalogJob;
use Yiggle\Hive\Catalog\Domain\Model\CatalogJobItem;
use Yiggle\Hive\Catalog\Domain\Repository\CatalogJobRepositoryInterface;

/**
 * A job as the admin follows it: progress, counts and the refused items with their reason in the editor's language.
 * An item names itself through its data's `label`, or else by its product's name.
 *
 * @internal
 */
final readonly class CatalogJobReport
{
    public const int SHOWN_REFUSALS = 200;

    public const string LABEL = 'label';

    public function __construct(
        private CatalogJobRepositoryInterface $jobs,
        private ProductListQueryInterface $list,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function of(CatalogJob $job, string $userLocale): array
    {
        $refused = $job->isDone() ? $this->jobs->refusedItems($job, self::SHOWN_REFUSALS) : [];
        $names = $this->productNames($job, $refused);

        return [
            'id' => $job->getId(),
            'status' => $job->getStatus()->value,
            'trial' => $job->isTrial(),
            'total' => $job->getTotal(),
            'done' => $job->getPosition(),
            'changed' => $job->getChanged(),
            'refused' => $job->getRefused(),
            'refusals' => array_map(fn (CatalogJobItem $item): array => [
                'position' => $item->getPosition(),
                'name' => \is_string($item->getData()[self::LABEL] ?? null) ? $item->getData()[self::LABEL] : ($names[$item->getSubject()] ?? $item->getSubject()),
                'reason' => $this->translator->trans((string) $item->getRefusal(), $item->getRefusalParameters(), 'admin', $userLocale),
            ], $refused),
        ];
    }

    /**
     * @param list<CatalogJobItem> $items
     *
     * @return array<string, string>
     */
    private function productNames(CatalogJob $job, array $items): array
    {
        $ids = array_values(array_filter(array_map(static fn (CatalogJobItem $item): ?string => isset($item->getData()[self::LABEL]) ? null : $item->getSubject(), $items)));
        if ($ids === []) {
            return [];
        }
        $names = [];
        foreach ($this->list->page($job->getLocale(), 1, \count($ids), null, new ProductListFilter(), $ids)['items'] as $row) {
            $names[$row['id']] = $row['name'] ?? $row['sku'] ?? $row['id'];
        }

        return $names;
    }
}
