<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Settings;

use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSectionInterface;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSummaryInterface;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsTab;
use Yiggle\Hive\Form\Application\Admin\Settings\SettingsSummary;
use Yiggle\Hive\Form\Application\Admin\Settings\StatusMailFields;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsSectionBuilder;
use Yiggle\Hive\Shop\Application\Form\ProductForms;
use Yiggle\Hive\Shop\Domain\FulfilmentMailType;

/**
 * The words of the mails that say an order was sent or lies ready, on a form that sells products. Whether a mail goes
 * out is decided per order.
 *
 * @internal
 */
final readonly class FulfilmentMailsSection implements FormSettingsSectionInterface, FormSettingsSummaryInterface
{
    private const string SELLS_PRODUCTS = 'sellsProducts';

    private const string LABEL = 'yiggle_hive.shop.mails.';

    /**
     * Payload prefix by mail.
     */
    private const array MAILS = [
        'sentMail' => FulfilmentMailType::Sent,
        'readyMail' => FulfilmentMailType::Ready,
    ];

    #[\Override]
    public static function key(): string
    {
        return 'shop.fulfilment_mails';
    }

    #[\Override]
    public static function payloadKeys(): array
    {
        return array_merge(...array_map(StatusMailFields::payloadKeys(...), array_keys(self::MAILS)));
    }

    #[\Override]
    public function tab(): string
    {
        return FormSettingsTab::EMAILS;
    }

    #[\Override]
    public function position(): int
    {
        return 230;
    }

    #[\Override]
    public function isAvailable(): bool
    {
        return true;
    }

    #[\Override]
    public function build(SettingsSectionBuilder $section): void
    {
        $section->title(self::LABEL . 'title')->help(self::LABEL . 'info')
            ->visibleIf(self::SELLS_PRODUCTS . ' == true');
        foreach (self::MAILS as $prefix => $type) {
            $section->field($prefix . 'Heading', 'hive_view_link', self::LABEL . $type->value);
            new StatusMailFields($type, $prefix)->build($section, textHelp: self::LABEL . $type->value . '_text_info', subjectHelp: self::LABEL . $type->value . '_subject_info');
        }
    }

    #[\Override]
    public function read(FormInterface $form): array
    {
        $values = [
            self::SELLS_PRODUCTS => ProductForms::sells($form),
        ];
        foreach (self::MAILS as $prefix => $type) {
            $values += new StatusMailFields($type, $prefix)->read($form);
        }

        return $values;
    }

    #[\Override]
    public function summary(FormInterface $form): SettingsSummary
    {
        $own = array_filter(self::MAILS, static function (FulfilmentMailType $type) use ($form): bool {
            $mail = $form->getMailSettings()->getStatusMail($type);

            return $mail->subject !== null || $mail->text !== null;
        });

        return new SettingsSummary(self::LABEL . 'summary', [
            'count' => \count($own),
        ]);
    }

    #[\Override]
    public function write(FormInterface $form, array $payload): void
    {
        foreach (self::MAILS as $prefix => $type) {
            if (array_intersect_key($payload, array_flip(StatusMailFields::payloadKeys($prefix))) !== []) {
                new StatusMailFields($type, $prefix)->write($form, $payload);
            }
        }
    }
}
