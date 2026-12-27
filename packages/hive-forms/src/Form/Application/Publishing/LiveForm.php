<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Publishing;

use Yiggle\Hive\Form\Application\OptionSource\OptionSourceRegistry;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Model\FormVersion;
use Yiggle\Hive\Form\Domain\Repository\FormRepositoryInterface;
use Yiggle\Hive\Form\Domain\Repository\FormVersionRepositoryInterface;

/**
 * While changes wait, visitors get the questions that went live last, with the settings of today.
 *
 * @internal
 */
final readonly class LiveForm implements LiveFormsInterface
{
    public function __construct(
        private FormRepositoryInterface $forms,
        private FormVersionRepositoryInterface $versions,
        private OptionSourceRegistry $optionSources,
    ) {
    }

    /**
     * Null when visitors do not get the form.
     */
    #[\Override]
    public function find(string $uuid): ?FormInterface
    {
        $form = $this->forms->findByUuid($uuid);

        return $form?->isPublished() === true ? $this->of($form) : null;
    }

    /**
     * What it returns is only to be read: it can be a copy that is never saved.
     */
    public function of(FormInterface $form): FormInterface
    {
        $version = Form::of($form)->hasChangesWaiting() ? $this->versions->latest($form) : null;

        return $version === null ? $form : $this->at($version, $form);
    }

    /**
     * A source of options offers what it has now, not what it had then.
     */
    public function at(FormVersion $version, FormInterface $form): FormInterface
    {
        $copy = $version->definition()->asForm($form);
        foreach ($copy->formSteps()->ordered() as $step) {
            foreach ($step->getStepFields() as $stepField) {
                $this->optionSources->applyTo($stepField->getField(), $copy);
            }
        }

        return $copy;
    }
}
