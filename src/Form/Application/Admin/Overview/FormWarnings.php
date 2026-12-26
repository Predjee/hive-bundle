<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin\Overview;

use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\NativeClock;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsTab;
use Yiggle\Hive\Form\Application\Validation\FormDefinitionValidator;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * Mails that reach nobody are warned about by the section summaries.
 *
 * @internal
 */
final readonly class FormWarnings implements FormOverviewWarningsInterface
{
    private const string PREFIX = 'yiggle_hive.form.overview.warnings.';

    public function __construct(
        private FormDefinitionValidator $validator,
        private ClockInterface $clock = new NativeClock(),
    ) {
    }

    #[\Override]
    public function warnings(FormInterface $form): array
    {
        $warnings = [];
        if (! $form->isPublished()) {
            $warnings[] = new OverviewWarning(self::PREFIX . 'draft', FormSettingsTab::SETTINGS, 'form.general');
        }

        if (Form::of($form)->hasChangesWaiting()) {
            $warnings[] = new OverviewWarning(self::PREFIX . 'changes_waiting', OverviewWarning::STEPS_TAB);
        }

        if ($form->formSteps()->ordered() === []) {
            $warnings[] = new OverviewWarning(self::PREFIX . 'no_steps', OverviewWarning::STEPS_TAB);
        } else {
            $problems = \count($this->validator->stepProblems($form));
            if ($problems > 0) {
                $warnings[] = new OverviewWarning(self::PREFIX . 'step_problems', OverviewWarning::STEPS_TAB, parameters: [
                    'count' => $problems,
                ]);
            }
        }

        $openUntil = $form->getAvailabilitySettings()->getOpenUntil();
        if ($openUntil !== null && $openUntil < $this->clock->now()) {
            $warnings[] = new OverviewWarning(self::PREFIX . 'closed', FormSettingsTab::SETTINGS, 'form.registering');
        }

        return $warnings;
    }
}
