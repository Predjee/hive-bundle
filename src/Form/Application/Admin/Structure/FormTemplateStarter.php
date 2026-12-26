<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin\Structure;

use Yiggle\Hive\Form\Application\Template\FormTemplateInterface;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;

/**
 * Gives a new form the questions of the template the editor chose, in the form's language.
 *
 * @internal
 */
final readonly class FormTemplateStarter
{
    public function __construct(
        private StarterFields $fields,
    ) {
    }

    public function fill(Form $form, FormTemplateInterface $template): void
    {
        $steps = [];
        foreach ($template->steps() as $key => $title) {
            $steps[$key] = new Step()->retitle($this->fields->text($form, $title))->placeAt(\count($steps));
            $form->formSteps()->add($steps[$key]);
        }
        $this->fields->place($form, $steps, $template->fields());
        $email = StarterFields::emailOf($template->fields());
        if ($email !== null) {
            $mails = $form->getMailSettings();
            $form->changeMailSettings($mails->withCustomerMail($mails->customerMail()->withToField($email)));
        }
    }
}
