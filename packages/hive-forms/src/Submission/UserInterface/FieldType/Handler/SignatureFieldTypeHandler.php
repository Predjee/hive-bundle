<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\FieldType\Handler;

use Yiggle\Hive\Form\Domain\Condition\ConditionOperator;
use Yiggle\Hive\Form\Domain\FieldType\AbstractFieldTypeHandler;
use Yiggle\Hive\Form\Domain\FieldType\AsFieldType;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\FieldType\FieldSetting;
use Yiggle\Hive\Form\Domain\FieldType\FileAnswerInterface;
use Yiggle\Hive\Form\Domain\FieldType\FileUploadAdminMail;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Submission\UserInterface\FieldType\WebsiteFieldTypeInterface;
use Yiggle\Hive\Submission\UserInterface\Form\Type\SignatureType;

/**
 * Drawn or typed in the browser and sent as a picture, so everything that holds for an uploaded file holds for it.
 *
 * @internal
 */
#[AsFieldType(self::KEY)]
final class SignatureFieldTypeHandler extends AbstractFieldTypeHandler implements WebsiteFieldTypeInterface, FileAnswerInterface
{
    public const string KEY = CoreFieldType::SIGNATURE;

    #[\Override]
    public function adminMail(array $config): FileUploadAdminMail
    {
        return FileUploadAdminMail::fromConfig($config);
    }

    #[\Override]
    public function getSymfonyType(): string
    {
        return SignatureType::class;
    }

    #[\Override]
    public function getSupportedConditionOperators(): array
    {
        return [ConditionOperator::IsFilled, ConditionOperator::IsEmpty];
    }

    #[\Override]
    public function isAllowedInsideRepeatableGroup(): bool
    {
        return false;
    }

    #[\Override]
    public function getSuluProperties(): array
    {
        return FieldSetting::list(
            FieldSetting::textLine('help', 'yiggle_hive.form.field.text.help'),
            FieldSetting::singleSelect(FileUploadAdminMail::CONFIG_KEY, 'yiggle_hive.form.field.file_upload.admin_mail', [
                FileUploadAdminMail::Link->value => 'yiggle_hive.form.field.file_upload.admin_mail_link',
                FileUploadAdminMail::Attachment->value => 'yiggle_hive.form.field.file_upload.admin_mail_attachment',
            ]),
        );
    }

    #[\Override]
    public function buildSymfonyOptions(array $config): array
    {
        return [
            'help' => FieldConfig::of($config)->nullableString('help'),
        ];
    }

    #[\Override]
    public function getAdminIcon(): string
    {
        return 'su-brush';
    }

    #[\Override]
    public function getAdminCategory(): string
    {
        return self::CATEGORY_ADVANCED;
    }

    #[\Override]
    protected function shouldUseNotBlankForRequired(): bool
    {
        // As with an upload: the type checks it, because its data is a list of stored files.
        return false;
    }
}
