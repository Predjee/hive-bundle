<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\UserInterface\Admin\Resource;

use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * @internal
 */
final readonly class FormResource implements \JsonSerializable
{
    private function __construct(
        private FormInterface $form,
        private FormSettingsResource $settings,
    ) {
    }

    public static function fromEntity(FormInterface $form, FormSettingsResource $settings = new FormSettingsResource()): self
    {
        return new self($form, $settings);
    }

    /**
     * The form's own keys win over a settings value of the same name.
     *
     * @return array<string, mixed>
     */
    #[\Override]
    public function jsonSerialize(): array
    {
        return [
            ...$this->settings->toArray(),
            'id' => $this->form->getUuid(),
            'title' => $this->form->getTitle(),
            'kind' => $this->form->getKind(),
            'steps' => array_map(StepResource::fromEntity(...), $this->form->formSteps()->ordered()),
            'revision' => $this->form->getRevision(),
            'changesWaiting' => Form::of($this->form)->hasChangesWaiting(),
        ];
    }
}
