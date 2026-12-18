<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Brand;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Repository\FormBrandRepositoryInterface;
use Yiggle\Hive\Shared\Application\Brand\BrandResolver;
use Yiggle\Hive\Shared\Application\Brand\BrandStylesheet;
use Yiggle\Hive\Shared\Domain\Brand\BrandChannel;
use Yiggle\Hive\Shared\Domain\Brand\BrandContext;

/**
 * The brand stylesheet of one form: the house style with what the form set laid over it.
 *
 * @internal
 */
final readonly class FormStylesheet
{
    public function __construct(
        private BrandResolver $resolver,
        private FormBrandRepositoryInterface $formBrands,
    ) {
    }

    /**
     * @return array{version: string, css: string}|null null for a form that looks as the stylesheet does
     */
    public function of(FormInterface $form): ?array
    {
        return BrandStylesheet::of($this->resolver->resolve(new BrandContext(
            BrandChannel::Form,
            formUuid: $form->getUuid(),
            formBrand: $this->formBrands->overridesOf($form),
        )), $form->getUuid());
    }
}
