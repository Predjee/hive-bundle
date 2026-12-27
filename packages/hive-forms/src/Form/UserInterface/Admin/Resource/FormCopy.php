<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\UserInterface\Admin\Resource;

use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSections;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * A form as the admin would send it to make a second one like it: a draft, with ids of its own everywhere, also where its conditions and
 * settings point at a step, a field or an option.
 *
 * @internal
 */
final readonly class FormCopy
{
    public function __construct(
        private FormSettingsSections $sections,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function of(FormInterface $form, string $title): array
    {
        $steps = self::asArray(array_map(StepResource::fromEntity(...), $form->formSteps()->ordered()));
        $ids = [];
        array_walk_recursive($steps, static function (mixed $value, int|string $key) use (&$ids): void {
            if ($key === 'id' && \is_string($value) && Uuid::isValid($value)) {
                $ids[$value] = Uuid::v7()->toRfc4122();
            }
        });

        return [
            ...self::asArray($this->sections->readEditable($form), $ids),
            'title' => $title,
            'status' => 'draft',
            'steps' => self::asArray($steps, $ids),
        ];
    }

    /**
     * @param array<array-key, mixed> $values
     * @param array<string, string> $ids the new id by the old one
     *
     * @return array<array-key, mixed>
     */
    private static function asArray(array $values, array $ids = []): array
    {
        $json = json_encode($values, \JSON_THROW_ON_ERROR);
        $copy = json_decode($ids === [] ? $json : strtr($json, $ids), true, flags: \JSON_THROW_ON_ERROR);

        return \is_array($copy) ? $copy : [];
    }
}
