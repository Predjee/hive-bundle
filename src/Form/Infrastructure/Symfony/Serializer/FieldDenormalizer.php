<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Infrastructure\Symfony\Serializer;

use Symfony\Component\Serializer\Normalizer\DenormalizerAwareInterface;
use Symfony\Component\Serializer\Normalizer\DenormalizerAwareTrait;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Yiggle\Hive\Form\Application\Admin\StepFieldInput;

/**
 * @internal Serializer helper used by the Sulu admin integration.
 */
final class FieldDenormalizer implements DenormalizerInterface, DenormalizerAwareInterface
{
    use DenormalizerAwareTrait;

    public const string CONTEXT_ALREADY_CALLED = 'yiggle_hive_field_denormalizer_called';

    private const array STEP_FIELD_KEYS = ['id', 'conditions'];

    private const array FIELD_KEYS = ['type', 'name', 'label'];

    private const array SETTINGS_KEYS = ['width', 'required', 'includeInAdminMail', 'includeInCustomerMail'];

    #[\Override]
    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): mixed
    {
        $context[self::CONTEXT_ALREADY_CALLED] = true;

        if (! is_array($data)) {
            throw new \InvalidArgumentException('Field data must be an array.');
        }

        $field = self::only($data, self::FIELD_KEYS);
        $field['rawConfig'] = array_diff_key($data, array_flip([...self::STEP_FIELD_KEYS, ...self::FIELD_KEYS, ...self::SETTINGS_KEYS]));

        return $this->denormalizer->denormalize([
            ...self::only($data, self::STEP_FIELD_KEYS),
            'field' => $field,
            'settings' => self::only($data, self::SETTINGS_KEYS),
        ], $type, $format, $context);
    }

    /**
     * @param array<mixed> $data
     * @param list<string> $keys
     * @return array<mixed>
     */
    private static function only(array $data, array $keys): array
    {
        return array_intersect_key($data, array_flip($keys));
    }

    #[\Override]
    public function supportsDenormalization(mixed $data, string $type, ?string $format = null, array $context = []): bool
    {
        if (isset($context[self::CONTEXT_ALREADY_CALLED])) {
            return false;
        }

        return $type === StepFieldInput::class && is_array($data) && ! empty($data);
    }

    #[\Override]
    public function getSupportedTypes(?string $format): array
    {
        return [
            StepFieldInput::class => true,
        ];
    }
}
