<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Brand;

use Yiggle\Hive\Shared\Application\Brand\BrandPreviewPartInterface;

/**
 * A form.
 *
 * @internal
 */
final readonly class FormPreviewPart implements BrandPreviewPartInterface
{
    #[\Override]
    public function part(): string
    {
        return 'form';
    }
}
