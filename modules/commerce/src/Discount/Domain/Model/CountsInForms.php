<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Domain\Model;

use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * In which forms a discount counts. The class that uses it names the table.
 *
 * @internal
 */
trait CountsInForms
{
    /**
     * Apart from the forms themselves: when the last of them is deleted, the discount counts nowhere instead of everywhere.
     */
    #[ORM\Column(name: 'limited_to_forms', type: 'boolean', options: [
        'default' => false,
    ])]
    private bool $limitedToForms = false;

    /**
     * @var Collection<int, FormInterface>
     */
    #[ORM\ManyToMany(targetEntity: FormInterface::class)]
    private Collection $forms;

    /**
     * @return list<string>
     */
    private function ownForms(): array
    {
        return array_values($this->forms->map(static fn (FormInterface $form): string => $form->getUuid())->toArray());
    }

    /**
     * @param list<FormInterface> $forms none for every form
     */
    private function chooseForms(array $forms): self
    {
        $this->limitedToForms = $forms !== [];
        foreach (array_filter($this->forms->toArray(), static fn (FormInterface $form): bool => ! \in_array($form, $forms, true)) as $form) {
            $this->forms->removeElement($form);
        }
        foreach ($forms as $form) {
            if (! $this->forms->contains($form)) {
                $this->forms->add($form);
            }
        }

        return $this;
    }
}
