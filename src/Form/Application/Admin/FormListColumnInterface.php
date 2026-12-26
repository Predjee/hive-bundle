<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * @api
 */
#[AutoconfigureTag]
interface FormListColumnInterface
{
    /**
     * @return array<string, scalar|null> list fields by name, as declared in the `hive_forms` list metadata
     */
    public function columns(FormInterface $form): array;
}
