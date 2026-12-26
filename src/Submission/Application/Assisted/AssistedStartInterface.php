<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Assisted;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * Where an editor starts who fills in a form that does not begin with its first question, such as a checkout.
 *
 * @internal
 */
#[AutoconfigureTag]
interface AssistedStartInterface
{
    /**
     * @return string|null the path of a page of the website; null for a form of another kind
     */
    public function pathFor(FormInterface $form, string $locale): ?string;

    /**
     * The forms that can take its place on the way, such as the checkout in another language.
     *
     * @return list<string> their uuids
     */
    public function formsBeside(FormInterface $form): array;
}
