<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Model;

use Doctrine\Common\Collections\Collection;

/**
 * The steps of one form: a step added belongs to the form, and readers walk them by position, also before they are
 * saved.
 *
 * @internal
 */
final readonly class FormSteps
{
    /**
     * @param Collection<int, Step> $steps the form's own collection, which Doctrine persists
     */
    public function __construct(
        private Form $form,
        private Collection $steps,
    ) {
    }

    public function add(Step $step): void
    {
        if (! $this->steps->contains($step)) {
            $this->steps->add($step);
            $step->attachTo($this->form);
        }
    }

    public function remove(Step $step): void
    {
        $this->steps->removeElement($step);
    }

    /**
     * @return list<Step>
     */
    public function ordered(): array
    {
        $steps = array_values($this->steps->toArray());
        usort($steps, static fn (Step $a, Step $b): int => $a->getPosition() <=> $b->getPosition());

        return $steps;
    }
}
