<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Template;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Submission\Application\FieldValue\FieldValueMapper;

/**
 * An answer as plain mail text: mapped to what the person chose, translated, and flattened to one line; a repeatable
 * group's answer as one such text per row field.
 *
 * @internal
 */
final readonly class MailAnswerText
{
    private const string TRANSLATION_DOMAIN = 'yiggle_hive';

    public function __construct(
        private FieldValueMapper $fieldValueMapper,
        private TranslatorInterface $translator,
        private SiteClock $clock = new SiteClock(),
    ) {
    }

    /**
     * The day of a moment, such as when the form was sent.
     */
    public function dayOf(\DateTimeImmutable $moment): string
    {
        return $this->clock->dateText($moment, $this->translator->getLocale());
    }

    public function text(Field $field, mixed $answer): string
    {
        return $this->stringify($this->translateValue($this->fieldValueMapper->map($field, $answer)));
    }

    /**
     * Mapped and translated, not flattened; a date answer comes back as text.
     */
    public function display(Field $field, mixed $answer): mixed
    {
        $display = $this->translateValue($this->fieldValueMapper->map($field, $answer));

        return $display instanceof \DateTimeInterface ? $this->stringify($display) : $display;
    }

    /**
     * @param array<string, mixed> $config
     * @return list<array<string, string>> per row: "nr" and row field name => display text
     */
    public function rows(array $config, mixed $value): array
    {
        $rowFields = FieldConfig::of($config)->namedRowFields();
        $rows = [];
        foreach (\is_array($value) ? array_values($value) : [] as $index => $entry) {
            $rows[] = [
                'nr' => (string) ($index + 1),
                ...$this->rowTexts($rowFields, \is_array($entry) ? $entry : []),
            ];
        }

        return $rows;
    }

    /**
     * @param array<string, array<string, mixed>> $rowFields
     * @param array<mixed>                        $entry
     *
     * @return array<string, string> display text per row field name
     */
    private function rowTexts(array $rowFields, array $entry): array
    {
        $texts = [];
        foreach ($rowFields as $name => $rowField) {
            $options = \is_array($rowField['options'] ?? null) ? $rowField['options'] : [];
            $texts[$name] = $this->stringify($this->translateValue($this->fieldValueMapper->mapFromConfig($entry[$name] ?? null, $rowField, $options)));
        }

        return $texts;
    }

    private function stringify(mixed $value): string
    {
        return match (true) {
            \is_array($value) && \array_key_exists('value', $value) => $this->stringify($value['value']),
            \is_array($value) => implode(', ', array_filter(array_map($this->stringify(...), $value), static fn (string $part): bool => $part !== '')),
            \is_bool($value) => $value ? $this->trans('mail.yes') : $this->trans('mail.no'),
            \is_scalar($value) => (string) $value,
            $value instanceof \DateTimeInterface => SiteClock::dayText($value, $this->translator->getLocale()),
            default => '',
        };
    }

    private function translateValue(mixed $value): mixed
    {
        if ($value instanceof TranslatableInterface) {
            return $value->trans($this->translator);
        }

        if (\is_array($value)) {
            return array_map(function (mixed $v): mixed {
                if (\is_array($v) && \array_key_exists('value', $v)) {
                    $v['value'] = $this->translateValue($v['value']);

                    return $v;
                }

                return $this->translateValue($v);
            }, $value);
        }

        return $value;
    }

    private function trans(string $id): string
    {
        return $this->translator->trans(self::TRANSLATION_DOMAIN . '.' . $id, [], self::TRANSLATION_DOMAIN);
    }
}
