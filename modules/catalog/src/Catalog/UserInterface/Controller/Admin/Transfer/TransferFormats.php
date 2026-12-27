<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Admin\Transfer;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Yiggle\Hive\Catalog\Application\Transfer\CatalogFormatInterface;
use Yiggle\Hive\Catalog\Application\Transfer\CatalogFormats;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;

/**
 * A file format by its key; an unknown one is not found.
 *
 * @internal
 */
final readonly class TransferFormats
{
    public const string PATH = '/admin/api/hive/catalog/';

    public function __construct(
        private CatalogFormats $formats,
    ) {
    }

    public function get(string $key): CatalogFormatInterface
    {
        try {
            return $this->formats->get($key);
        } catch (CatalogRuleViolation $unknown) {
            throw new NotFoundHttpException($unknown->getMessage());
        }
    }

    /**
     * @return list<string>
     */
    public static function strings(mixed $values): array
    {
        return \is_array($values) ? array_values(array_filter($values, static fn (mixed $value): bool => \is_string($value) && $value !== '')) : [];
    }
}
