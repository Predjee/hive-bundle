<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Infrastructure\Mail\Sulu\Settings;

use Yiggle\Hive\Form\Application\Admin\AdminConditionParser;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSectionInterface;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSummaryInterface;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsTab;
use Yiggle\Hive\Form\Application\Admin\Settings\SettingsPayload;
use Yiggle\Hive\Form\Application\Admin\Settings\SettingsSummary;
use Yiggle\Hive\Form\Application\Condition\ConditionFieldTypes;
use Yiggle\Hive\Form\Application\Pricing\FormPaymentProfileInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Infrastructure\Mail\Sulu\Admin\EmailFieldProvider;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsBlockType;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsSectionBuilder;

/**
 * @internal
 */
final readonly class CustomerMailSection implements FormSettingsSectionInterface, FormSettingsSummaryInterface
{
    public function __construct(
        private ConditionFieldTypes $conditionFieldTypes,
        private FormPaymentProfileInterface $payments,
        private AdminConditionParser $conditions,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return 'mail.customer_mail';
    }

    #[\Override]
    public static function payloadKeys(): array
    {
        return [
            'sendCustomerMails', 'disableCustomerMails', 'customerEmailToField', 'customerSubject',
            'mailTextCustomer', 'customerTextBlocks', 'includeFormCopyInCustomerMail', 'includeReceiptInCustomerMail',
        ];
    }

    #[\Override]
    public function tab(): string
    {
        return FormSettingsTab::EMAILS;
    }

    #[\Override]
    public function position(): int
    {
        return 200;
    }

    #[\Override]
    public function isAvailable(): bool
    {
        return true;
    }

    #[\Override]
    public function build(SettingsSectionBuilder $section): void
    {
        $section->title('yiggle_hive.form.email.section_customer')
            ->help('yiggle_hive.form.email.section_customer_info');
        $section->switch('sendCustomerMails', 'yiggle_hive.form.switches.send_customer_mails')->colspan(6);
        $section->singleSelect('customerEmailToField', 'yiggle_hive.form.email.customer_email_field')->colspan(6)
            ->choicesFrom(EmailFieldProvider::class);
        $section->field('customerSubject', 'hive_mail_subject', 'yiggle_hive.form.email.subject_customer');
        $section->field('mailTextCustomer', 'hive_mail_text', 'yiggle_hive.form.email.customer_email_text');

        $fieldTypes = json_encode($this->conditionFieldTypes->all(), \JSON_THROW_ON_ERROR);
        $section->blocks('customerTextBlocks', 'yiggle_hive.form.email.text_blocks')
            ->help('yiggle_hive.form.email.text_blocks_info')
            ->blockType('text_block', 'yiggle_hive.form.email.text_block', static function (SettingsBlockType $block) use ($fieldTypes): void {
                $block->field('text', 'hive_mail_text', 'yiggle_hive.form.email.text_block_text');
                $block->field('files', 'media_selection', 'yiggle_hive.form.email.text_block_files')->help('yiggle_hive.form.email.text_block_files_info');
                $block->field('conditions', 'hive_condition', 'yiggle_hive.form.condition.text_block_title')
                    ->param('field_types', $fieldTypes)
                    ->param('scope', 'text_block');
            });

        $section->switch('includeFormCopyInCustomerMail', 'yiggle_hive.form.email.include_copy')->colspan(6);
        if ($this->payments->offersPrices()) {
            $section->switch('includeReceiptInCustomerMail', 'yiggle_hive.form.email.include_receipt')->colspan(6)
                ->visibleIf(MailFormFacts::RECEIPT_APPLIES);
        }
    }

    /**
     * The send switch is derived from the stored disable flag.
     */
    #[\Override]
    public function read(FormInterface $form): array
    {
        $mail = $form->getMailSettings();

        return [
            'sendCustomerMails' => ! $mail->customerMail()->isDisabled(),
            'disableCustomerMails' => $mail->customerMail()->isDisabled(),
            'customerEmailToField' => $mail->customerMail()->toField(),
            'customerSubject' => $mail->customerMail()->subject(),
            'mailTextCustomer' => $mail->customerMail()->text(),
            'customerTextBlocks' => array_map(static fn (array $block): array => [
                'type' => 'text_block',
                'text' => $block['text'],
                'files' => [
                    'ids' => $block['files'] ?? [],
                ],
                'conditions' => $block['conditions'] ?? null,
            ], $mail->customerMail()->textBlocks()),
            'includeFormCopyInCustomerMail' => $mail->customerMail()->includesFormCopy(),
            'includeReceiptInCustomerMail' => $mail->customerMail()->includesReceipt(),
        ];
    }

    #[\Override]
    public function write(FormInterface $form, array $payload): void
    {
        $values = new SettingsPayload($payload);
        $mail = $form->getMailSettings();
        // Sulu sends the stored disable flag back next to the switch, so the switch wins.
        $send = $values->bool('sendCustomerMails');

        $customer = $mail->customerMail();
        $customer = $customer
            ->withDisabled($send !== null ? ! $send : ($values->bool('disableCustomerMails') ?? $customer->isDisabled()))
            ->withToField($values->stringOr('customerEmailToField', $customer->toField()))
            ->withSubject($values->stringOr('customerSubject', $customer->subject()))
            ->withText($values->stringOr('mailTextCustomer', $customer->text()))
            ->withFormCopy($values->bool('includeFormCopyInCustomerMail') ?? $customer->includesFormCopy())
            ->withReceipt($values->bool('includeReceiptInCustomerMail') ?? $customer->includesReceipt());

        $blocks = $values->rows('customerTextBlocks');
        if ($blocks !== null) {
            $customer = $customer->withTextBlocks($this->textBlocks($blocks));
        }

        $form->changeMailSettings($mail->withCustomerMail($customer));
    }

    /**
     * A removed field counts as none chosen.
     */
    #[\Override]
    public function summary(FormInterface $form): SettingsSummary
    {
        $mail = $form->getMailSettings();
        $label = $this->fieldLabel($form, $mail->customerMail()->toField() ?? '');

        $missing = ! $mail->customerMail()->isDisabled() && $label === null;

        return new SettingsSummary('yiggle_hive.form.email.section_customer_summary', [
            'state' => match (true) {
                $mail->customerMail()->isDisabled() => 'off',
                $missing => 'missing',
                default => 'on',
            },
            'field' => $label ?? '',
        ], $missing ? 'yiggle_hive.form.overview.warnings.no_customer_address' : null);
    }

    /**
     * So an editor can leave an empty block behind.
     *
     * @param list<array<string, mixed>> $blocks
     * @return list<array{text: string, files?: list<int>, conditions?: array<string, mixed>}>
     */
    private function textBlocks(array $blocks): array
    {
        $result = [];
        foreach ($blocks as $index => $block) {
            $values = new SettingsPayload($block);
            $text = $values->string('text') ?? '';
            $files = self::mediaIds($values->object('files') ?? []);
            if (trim(strip_tags($text)) === '' && $files === []) {
                continue;
            }

            $conditions = $this->conditions->parse($values->object('conditions'), \sprintf('text block %d', $index + 1));
            $result[] = [
                'text' => $text,
                ...($files === [] ? [] : [
                    'files' => $files,
                ]),
                ...($conditions === null ? [] : [
                    'conditions' => $conditions->toArray(),
                ]),
            ];
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $selection as Sulu's media selection sends it
     *
     * @return list<int>
     */
    private static function mediaIds(array $selection): array
    {
        return \is_array($selection['ids'] ?? null) ? array_values(array_filter($selection['ids'], \is_int(...))) : [];
    }

    private function fieldLabel(FormInterface $form, string $name): ?string
    {
        $field = $name === '' ? null : $form->formSteps()->fieldNamed($name);
        if ($field === null) {
            return null;
        }
        $label = trim($field->getLabel());

        return $label === '' ? $name : $label;
    }
}
