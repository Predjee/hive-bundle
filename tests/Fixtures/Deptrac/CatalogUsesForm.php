<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Fixture;

use Yiggle\Hive\Form\Domain\Model\Form;

/**
 * Breaks the rule that the catalogue only uses Shared; never autoloaded.
 */
final readonly class CatalogUsesForm
{
    public function __construct(
        public Form $form,
    ) {
    }
}
