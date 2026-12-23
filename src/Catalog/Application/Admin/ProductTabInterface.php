<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormInterface;

/**
 * A tab another slice or a host adds to every product, such as selling details. Its form is built like any admin form;
 * its data is read with the product and written in the same save. Autoconfigured services are tagged.
 *
 * @api
 */
#[AutoconfigureTag(self::TAG)]
interface ProductTabInterface extends AdminFormInterface
{
    public const string TAG = 'yiggle_hive.catalog.product_tab';

    /**
     * Translation key (domain `admin`) of the tab's title.
     */
    public function title(): string;

    /**
     * @return array<string, mixed> the tab's fields by name
     */
    public function read(string $productId, string $locale): array;

    /**
     * Called in the transaction that saves the product, with the whole form.
     *
     * @param array<string, mixed> $data
     */
    public function write(string $productId, array $data, string $locale): void;
}
