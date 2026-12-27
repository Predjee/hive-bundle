<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin\Structure;

use Yiggle\Hive\Form\Application\Kind\FormKindInterface;
use Yiggle\Hive\Form\Application\Mail\OrganisationMailboxInterface;
use Yiggle\Hive\Form\Application\Template\FormTemplates;
use Yiggle\Hive\Form\Domain\Model\Form;

/**
 * What a new form starts with: what its kind asks for, or else the questions of the chosen template, and who hears about
 * its submissions.
 *
 * @internal
 */
final readonly class FormStarter
{
    public function __construct(
        private FormKindStarter $kinds,
        private FormTemplateStarter $templates,
        private FormTemplates $available,
        private ?OrganisationMailboxInterface $mailbox = null,
    ) {
    }

    public function fill(Form $form, FormKindInterface $kind, string $templateKey): void
    {
        $template = $form->getSteps()->isEmpty() ? $this->available->find($templateKey) : null;
        $template === null ? $this->kinds->fill($form, $kind) : $this->templates->fill($form, $template);
        $this->report($form);
    }

    private function report(Form $form): void
    {
        $address = $this->mailbox?->address();
        $mail = $form->getMailSettings()->adminMail();
        if ($address === null || $mail->receivers() !== []) {
            return;
        }
        $form->changeMailSettings($form->getMailSettings()->withAdminMail($mail->withReceivers([[
            'type' => 'receiver',
            'email' => $address,
            'name' => null,
            'receiverType' => 'to',
        ]])));
    }
}
