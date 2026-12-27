<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Application\Admin;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Repository\FormRepositoryInterface;

/**
 * The forms an editor limits a discount to.
 *
 * @internal
 */
final readonly class ChosenForms
{
    public function __construct(
        private FormRepositoryInterface $forms,
    ) {
    }

    /**
     * Never fewer than were chosen: a discount without forms counts in all of them.
     *
     * @param list<string> $uuids
     * @return list<FormInterface>
     *
     * @throws InvalidDiscountCode
     */
    public function of(array $uuids): array
    {
        $uuids = array_values(array_unique($uuids));
        $forms = $uuids === [] ? [] : $this->forms->findByUuids($uuids);

        return \count($forms) === \count($uuids) ? $forms : throw InvalidDiscountCode::at('forms', 'yiggle_hive.commerce.discount_codes.form_gone');
    }
}
