<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Model;

use Doctrine\Common\Collections\Collection;

/**
 * The steps of one form: a step added belongs to the form, and readers walk them by position, also before they are
 * saved.
 *
 * @api
 */
final readonly class FormSteps
{
    /**
     * @internal
     * @param Collection<int, Step> $steps the form's own collection, which Doctrine persists
     */
    public function __construct(
        private Form $form,
        private Collection $steps,
    ) {
    }

    /**
     * @internal
     */
    public function add(Step $step): void
    {
        if (! $this->steps->contains($step)) {
            $this->steps->add($step);
            $step->attachTo($this->form);
        }
    }

    /**
     * @internal
     */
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

    /**
     * The first field with this name, in the order of the steps.
     */
    public function fieldNamed(string $name): ?Field
    {
        foreach ($this->ordered() as $step) {
            foreach ($step->getStepFields() as $stepField) {
                if ($stepField->getField()->getName() === $name) {
                    return $stepField->getField();
                }
            }
        }

        return null;
    }
}
