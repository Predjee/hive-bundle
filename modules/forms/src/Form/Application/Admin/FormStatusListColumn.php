<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * @internal "Draft", "Online" or "Online, changes waiting" in the forms list, from `published`.
 */
final readonly class FormStatusListColumn implements FormListColumnInterface
{
    public function __construct(
        private TranslatorInterface $translator,
    ) {
    }

    #[\Override]
    public function columns(FormInterface $form): array
    {
        return [
            'status' => $this->translator->trans(
                match (true) {
                    Form::of($form)->hasChangesWaiting() => 'yiggle_hive.form.status_waiting',
                    $form->isPublished() => 'yiggle_hive.form.status_online',
                    default => 'yiggle_hive.form.status_draft',
                },
                domain: 'admin',
            ),
            'online' => $form->isPublished(),
        ];
    }
}
