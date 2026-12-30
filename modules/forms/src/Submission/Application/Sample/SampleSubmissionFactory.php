<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Sample;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\Pricing\FormPaymentProfileInterface;
use Yiggle\Hive\Form\Application\Pricing\NoPaymentProfile;
use Yiggle\Hive\Form\Application\Pricing\PriceCalculatorInterface;
use Yiggle\Hive\Form\Domain\FieldType\FieldTypeRegistryInterface;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Submission\Domain\Model\AnswerKeys;
use Yiggle\Hive\Submission\Domain\Model\SearchText;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * @internal Builds an unsaved submission with an example answer for every field, for test mails and test webhook messages.
 */
final readonly class SampleSubmissionFactory
{
    public function __construct(
        private PriceCalculatorInterface $priceCalculator,
        private TranslatorInterface $translator,
        private FieldTypeRegistryInterface $fieldTypes,
        private FormPaymentProfileInterface $payments = new NoPaymentProfile(),
        private SiteClock $clock = new SiteClock(),
    ) {
    }

    public function create(FormInterface $form, string $email, ?string $origin): SubmissionInterface
    {
        $data = [];
        foreach ($form->getSteps() as $step) {
            foreach ($step->getStepFields() as $stepField) {
                $field = $stepField->getField();
                if (! $this->fieldTypes->takesAnswers($field->getType())) {
                    continue;
                }
                $data[$step->getUuid()][$field->getName()] = $this->sample($field->getType(), $field->getConfig(), $field->getLabel(), $email);
            }
        }

        $submission = new Submission(Form::of($form));
        $submission->recordAnswers($data, SearchText::none(), AnswerKeys::none());
        $submission->price($this->priceCalculator->getReceipt($form, $data)->getTotalMinor(), $this->payments->currency($form));
        if ($origin !== null) {
            $submission->returnTo($origin . '/');
        }
        $submission->complete();

        return $submission;
    }

    /**
     * @param array<string, mixed> $config
     */
    private function sample(string $type, array $config, ?string $label, string $email): mixed
    {
        $option = self::firstOption($config);
        if ($option !== null) {
            return str_ends_with($type, 'checkbox') || ($config['multiple'] ?? false) === true ? [$option] : $option;
        }

        return match ($type) {
            'email' => $email,
            'checkbox', 'checkbox_with_price' => true,
            'integer', 'number' => 1,
            'date' => $this->clock->today()->format('Y-m-d'),
            'tel' => '0612345678',
            'country' => 'NL',
            'time' => '10:00',
            'url' => 'https://www.example.com',
            'color' => '#c77700',
            'iban' => 'NL91ABNA0417164300',
            'repeatable_group' => [$this->row(FieldConfig::of($config)->namedRowFields(), $email)],
            default => $this->translator->trans('yiggle_hive.mail.test_mail.sample', [
                '%field%' => $label ?: $type,
            ], 'admin'),
        };
    }

    /**
     * @param array<string, mixed> $config
     */
    private static function firstOption(array $config): ?string
    {
        $options = \is_array($config['options'] ?? null) ? array_values($config['options']) : [];
        $first = $options[0] ?? null;

        return \is_array($first) && isset($first['value']) && \is_scalar($first['value']) ? (string) $first['value'] : null;
    }

    /**
     * @param array<string, array<string, mixed>> $rowFields by name
     * @return array<string, mixed>
     */
    private function row(array $rowFields, string $email): array
    {
        $row = [];
        foreach ($rowFields as $name => $rowField) {
            $row[$name] = $this->sample(\is_string($rowField['type'] ?? null) ? $rowField['type'] : 'text', $rowField, \is_string($rowField['label'] ?? null) ? $rowField['label'] : null, $email);
        }

        return $row;
    }
}
