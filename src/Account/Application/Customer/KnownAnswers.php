<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Customer;

use Yiggle\Hive\Crm\Application\Linking\ContactSubmissionsInterface;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\FieldType\FieldRole;
use Yiggle\Hive\Form\Domain\FieldType\RoleAnswers;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Submission\Application\Answers\AnswersByRoleInterface;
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
        private ContactSubmissionsInterface $sent,
        private AnswersByRoleInterface $answers,
    ) {
    }

    #[\Override]
    public function suggest(FormInterface $form): array
    {
        $customer = $this->customer->get();
        if ($customer === null) {
            return [];
        }
        $last = $this->sent->latestOf($customer->contactIds, true, 1)[0] ?? null;
        $given = $last === null ? null : $this->answers->of($last);
        $known = [];
        foreach ($form->getSteps() as $step) {
            $answers = [];
            foreach ($step->getStepFields() as $stepField) {
                $answers[$stepField->getField()->getName()] = self::answerTo($stepField->getField()->getType(), $stepField->getField()->getSetting('role'), $customer, $given);
            }
            $known[$step->getUuid()] = array_filter($answers, static fn (mixed $answer): bool => $answer !== null && $answer !== '');
        }

        return $known;
    }

    private static function answerTo(string $type, mixed $role, Customer $customer, ?RoleAnswers $given): mixed
    {
        if ($type === CoreFieldType::EMAIL) {
            return $customer->email;
        }
        $role = FieldRole::fromConfig($role);

        return $role === null || $role === FieldRole::MailConsent ? null : $given?->answer($role);
    }
}
