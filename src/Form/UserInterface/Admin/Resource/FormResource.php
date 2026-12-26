<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\UserInterface\Admin\Resource;

use Yiggle\Hive\Form\Application\Kind\DefaultFormKind;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * @internal
 */
final readonly class FormResource implements \JsonSerializable
{
    /**
     * @param array<int, StepResource> $steps
     */
    public function __construct(
        public string $id,
        public string $title,
        public array $steps,
        public int $revision = 1,
        private FormSettingsResource $settings = new FormSettingsResource(),
        public string $kind = DefaultFormKind::KEY,
    ) {
    }

    public static function fromEntity(FormInterface $form, FormSettingsResource $settings = new FormSettingsResource()): self
    {
        return new self(
            id: $form->getUuid(),
            title: $form->getTitle(),
            steps: array_map(StepResource::fromEntity(...), $form->formSteps()->ordered()),
            revision: $form->getRevision(),
            settings: $settings,
            kind: $form->getKind(),
        );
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
            'id' => $this->id,
            'title' => $this->title,
            'kind' => $this->kind,
            'steps' => $this->steps,
            'revision' => $this->revision,
        ];
    }
}
