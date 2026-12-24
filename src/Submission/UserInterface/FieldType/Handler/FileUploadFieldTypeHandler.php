<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\FieldType\Handler;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Form\Domain\Condition\ConditionOperator;
use Yiggle\Hive\Form\Domain\FieldType\AbstractFieldTypeHandler;
use Yiggle\Hive\Form\Domain\FieldType\AsFieldType;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\FieldType\FieldSetting;
use Yiggle\Hive\Form\Domain\FieldType\FileAnswerInterface;
use Yiggle\Hive\Form\Domain\FieldType\FileUploadAdminMail;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Form\Domain\Model\FileKind;
use Yiggle\Hive\Submission\UserInterface\FieldType\WebsiteFieldTypeInterface;
use Yiggle\Hive\Submission\UserInterface\Form\Type\FileUploadType;

/**
 * @internal Built-in field type handler.
 */
#[AsFieldType(self::KEY)]
final class FileUploadFieldTypeHandler extends AbstractFieldTypeHandler implements WebsiteFieldTypeInterface, FileAnswerInterface
{
    public const string KEY = CoreFieldType::FILE_UPLOAD;

    public function __construct(
        #[Autowire(param: 'yiggle_hive.uploads.max_file_size_mb')]
        private readonly int $maxFileSizeMb = 10,
    ) {
    }

    #[\Override]
    public function adminMail(array $config): FileUploadAdminMail
    {
        return FileUploadAdminMail::fromConfig($config);
    }

    #[\Override]
    public function getSymfonyType(): string
    {
        return FileUploadType::class;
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
        $kinds = [];
        foreach (FileKind::cases() as $kind) {
            $kinds[$kind->value] = 'yiggle_hive.form.field.file_upload.kind.' . $kind->value;
        }

        return FieldSetting::list(
            FieldSetting::multiSelect('kinds', 'yiggle_hive.form.field.file_upload.kinds', $kinds)
                ->infoText('yiggle_hive.form.field.file_upload.kinds_info')->colspan(12),
            FieldSetting::number('maxSizeMb', 'yiggle_hive.form.field.file_upload.max_size')->colspan(4)->min('1')->max((string) $this->maxFileSizeMb),
            FieldSetting::number('maxFiles', 'yiggle_hive.form.field.file_upload.max_files')->colspan(4)->min('1')->max('20'),
            FieldSetting::singleSelect(FileUploadAdminMail::CONFIG_KEY, 'yiggle_hive.form.field.file_upload.admin_mail', [
                FileUploadAdminMail::Link->value => 'yiggle_hive.form.field.file_upload.admin_mail_link',
                FileUploadAdminMail::Attachment->value => 'yiggle_hive.form.field.file_upload.admin_mail_attachment',
            ])->colspan(4),
            FieldSetting::textLine('help', 'yiggle_hive.form.field.text.help')->colspan(12),
        );
    }

    #[\Override]
    public function buildSymfonyOptions(array $config): array
    {
        $maxSize = FieldConfig::of($config)->int('maxSizeMb', 0);

        return [
            'kinds' => FieldConfig::of($config)->strings('kinds'),
            'max_size_mb' => $maxSize > 0 ? min($maxSize, $this->maxFileSizeMb) : $this->maxFileSizeMb,
            'max_files' => max(1, FieldConfig::of($config)->int('maxFiles', 1)),
            'help' => FieldConfig::of($config)->nullableString('help'),
        ];
    }

    #[\Override]
    public function getAdminIcon(): string
    {
        return 'su-upload';
    }

    #[\Override]
    public function getAdminCategory(): string
    {
        return self::CATEGORY_ADVANCED;
    }

    #[\Override]
    protected function shouldUseNotBlankForRequired(): bool
    {
        // The upload type checks required itself, because its data is a list of already stored files.
        return false;
    }
}
