<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Validation;

use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * Mails that would not reach anyone, and mail conditions that point to fields or options the form no longer has.
 *
 * @internal
 */
final class FormMailProblems
{
    private function __construct()
    {
    }

    /**
     * @return list<string>
     */
    public static function of(FormInterface $form, ConditionReferenceCheck $references): array
    {
        $adminMail = $form->getMailSettings()->adminMail();
        $customerMail = $form->getMailSettings()->customerMail();
        $problems = [];
        foreach ($adminMail->receivers() as $index => $receiver) {
            $receiverLabel = \sprintf('receiver %d (%s)', $index + 1, $receiver['email']);
            if (filter_var($receiver['email'], \FILTER_VALIDATE_EMAIL) === false) {
                $problems[] = \sprintf('%s is not a valid e-mail address.', ucfirst($receiverLabel));
            }
            $problems = [...$problems, ...$references->problems(ConditionReferenceCheck::conditions($receiver['conditions'] ?? null), $receiverLabel)];
        }
        foreach ($customerMail->textBlocks() as $index => $block) {
            $problems = [...$problems, ...$references->problems(ConditionReferenceCheck::conditions($block['conditions'] ?? null), \sprintf('extra customer text %d', $index + 1))];
        }
        if ($adminMail->mode()->mailsTheOrganisation() && $adminMail->receivers() === []) {
            $problems[] = 'The mail to us is enabled, but there are no receivers.';
        }
        if (! $customerMail->isDisabled() && ($customerMail->toField() ?? '') === '') {
            $problems[] = 'The mail to the customer is enabled, but no e-mail field is chosen to send it to.';
        }

        return $problems;
    }
}
