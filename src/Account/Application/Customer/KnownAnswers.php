<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Customer;

use Yiggle\Hive\Crm\Application\Linking\SubmissionAnswers;
use Yiggle\Hive\Crm\Domain\Repository\ContactLinkRepositoryInterface;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\FieldType\FieldRole;
use Yiggle\Hive\Form\Domain\FieldType\RoleAnswers;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Submission\Application\Flow\SuggestedAnswersInterface;

/**
 * Who is logged in finds their address filled in, as they gave it with their last order. A permission is asked every time.
 *
 * @internal
 */
final readonly class KnownAnswers implements SuggestedAnswersInterface
{
    public function __construct(
        private CurrentCustomerInterface $customer,
        private ContactLinkRepositoryInterface $links,
        private SubmissionAnswers $answers,
    ) {
    }

    #[\Override]
    public function suggest(FormInterface $form): array
    {
        $customer = $this->customer->get();
        if ($customer === null) {
            return [];
        }
        $last = $this->links->submissionsOf($customer->contactIds, true, [], 1, 1)[0] ?? null;
        $given = $last === null ? null : $this->answers->byRole($last);
        $known = [];
        foreach ($form->getSteps() as $step) {
            $answers = [];
            foreach ($step->getStepFields() as $stepField) {
                $answers[$stepField->getField()->getName()] = self::answerTo($stepField->getField(), $customer, $given);
            }
            $known[$step->getUuid()] = array_filter($answers, static fn (mixed $answer): bool => $answer !== null && $answer !== '');
        }

        return $known;
    }

    private static function answerTo(Field $field, Customer $customer, ?RoleAnswers $given): mixed
    {
        if ($field->getType() === CoreFieldType::EMAIL) {
            return $customer->email;
        }
        $role = FieldRole::fromConfig($field->getSetting('role'));

        return $role === null || $role === FieldRole::MailConsent ? null : $given?->answer($role);
    }
}
