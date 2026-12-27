<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin\Version;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Form\Domain\Definition\FormDefinition;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Model\FormVersion;
use Yiggle\Hive\Form\Domain\Repository\FormVersionRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\EditorsInterface;

/**
 * Decides around a save whether visitors get the changes, and keeps every version they got.
 *
 * @internal
 */
final readonly class FormPublication
{
    public const int KEPT_VERSIONS = 50;

    public function __construct(
        private FormVersionRepositoryInterface $versions,
        private EditorsInterface $editors,
        private ClockInterface $clock,
    ) {
    }

    /**
     * Call it before the form changes.
     *
     * @param SaveAs|null $as null keeps waiting changes waiting, and otherwise goes live at once
     *
     * @return bool whether changes that waited go live with this save
     */
    public function begin(FormInterface $form, ?SaveAs $as): bool
    {
        $form = Form::of($form);
        $waited = $form->hasChangesWaiting();
        if ($form->isPublished() && ! $waited) {
            $this->record($form, null, null);
        }
        if ($as === SaveAs::Draft) {
            $form->holdChanges();
        }
        if ($as === SaveAs::Publish) {
            $form->releaseChanges();
        }

        return $waited && ! $form->hasChangesWaiting();
    }

    /**
     * Call it once the form has changed.
     */
    public function complete(FormInterface $form): void
    {
        $form = Form::of($form);
        if (! $form->isPublished()) {
            return;
        }
        if (! $form->hasChangesWaiting()) {
            $this->record($form, $this->clock->now(), $this->editors->current());
        } elseif ($this->isLive($form)) {
            $form->releaseChanges();
        }
    }

    private function record(Form $form, ?\DateTimeImmutable $at, ?int $by): void
    {
        if ($this->isLive($form)) {
            return;
        }
        $number = ($this->versions->latest($form)?->getNumber() ?? 0) + 1;
        $this->versions->add(new FormVersion($form, $number, $at, $by));
        if ($number > self::KEPT_VERSIONS) {
            $this->versions->forgetBefore($form, $number - self::KEPT_VERSIONS + 1);
        }
    }

    private function isLive(Form $form): bool
    {
        return $this->versions->latest($form)?->definition()->asksTheSameAs(FormDefinition::of($form)) ?? false;
    }
}
