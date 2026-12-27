<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Customer;

use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\FieldType\FieldRole;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Submission\Application\Flow\SuggestedAnswersInterface;

/**
 * Who is logged in finds their address filled in, as they saved it or gave it with their last order. A permission is asked every time.
 *
 * @internal
 */
final readonly class KnownAnswers implements SuggestedAnswersInterface
{
    public function __construct(
        private CurrentCustomerInterface $customer,
        private CustomerDetails $details,
    ) {
    }

    #[\Override]
    public function suggest(FormInterface $form): array
    {
        $customer = $this->customer->get();
        if ($customer === null) {
            return [];
        }
        $known = [];
        $phone = $this->details->phone($customer);
        foreach ($form->getSteps() as $step) {
            $answers = [];
            foreach ($step->getStepFields() as $stepField) {
                $field = $stepField->getField();
                $answers[$field->getName()] = $this->answerTo($field->getType(), $field->getSetting('role'), $customer);
                // Another number in the same form is somebody else's, such as who to call in an emergency.
                if ($field->getType() === CoreFieldType::TEL) {
                    [$answers[$field->getName()], $phone] = [$phone, ''];
                }
            }
            $known[$step->getUuid()] = array_filter($answers, static fn (mixed $answer): bool => $answer !== null && $answer !== '');
        }

        return $known;
    }

    private function answerTo(string $type, mixed $role, Customer $customer): mixed
    {
        if ($type === CoreFieldType::EMAIL) {
            return $customer->email;
        }
        $role = FieldRole::fromConfig($role);

        return $role === null || $role === FieldRole::MailConsent ? null : $this->details->answer($customer, $role);
    }
}
