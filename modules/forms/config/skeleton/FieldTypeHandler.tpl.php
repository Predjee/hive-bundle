<?= "<?php\n" ?>

declare(strict_types=1);

namespace <?= $namespace ?>;

use Symfony\Component\Form\Extension\Core\Type\TextType;
use Yiggle\Hive\Form\Domain\FieldType\AbstractFieldTypeHandler;
use Yiggle\Hive\Form\Domain\FieldType\AsFieldType;
use Yiggle\Hive\Form\Domain\FieldType\FieldSetting;
use Yiggle\Hive\Submission\UserInterface\FieldType\WebsiteFieldTypeInterface;

#[AsFieldType(self::KEY)]
final class <?= $class_name ?> extends AbstractFieldTypeHandler implements WebsiteFieldTypeInterface
{
    public const string KEY = '<?= $key ?>';

    /**
     * The settings an editor fills in for this field; they come back as `$config`.
     */
    public function getSuluProperties(): array
    {
        return FieldSetting::list(
            FieldSetting::textLine('placeholder', 'yiggle_hive.form.field.text.placeholder')->colspan(6),
        );
    }

    public function getSymfonyType(): string
    {
        return TextType::class;
    }

    public function buildSymfonyOptions(array $config): array
    {
        return [
            'attr' => ['placeholder' => (string) ($config['placeholder'] ?? '')],
        ];
    }

    protected function maxLength(): int
    {
        return 255;
    }
}
