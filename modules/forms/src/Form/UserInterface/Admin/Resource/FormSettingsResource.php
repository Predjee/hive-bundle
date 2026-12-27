<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\UserInterface\Admin\Resource;

use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSectionInterface;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSections;
use Yiggle\Hive\Form\Application\Admin\Settings\SettingsSummary;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsConditions;

/**
 * The settings sections of a form as the admin edits them, with what the current user may not change or see.
 *
 * @internal
 */
final readonly class FormSettingsResource
{
    /**
     * @param array<string, mixed> $values see FormSettingsSectionInterface
     * @param list<string> $readOnly
     * @param list<string> $hidden
     * @param array<string, SettingsSummary> $summaries
     */
    public function __construct(
        private array $values = [],
        private array $readOnly = [],
        private array $hidden = [],
        private array $summaries = [],
    ) {
    }

    public static function of(FormSettingsSections $sections, FormInterface $form): self
    {
        return new self($sections->read($form), $sections->readOnly(), $sections->hidden(), $sections->summaries($form));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            ...$this->values,
            SettingsConditions::READ_ONLY_KEY => $this->readOnly,
            SettingsConditions::HIDDEN_KEY => $this->hidden,
            FormSettingsSectionInterface::SUMMARIES_KEY => array_map(
                static fn (SettingsSummary $summary): array => [
                    'key' => $summary->key,
                    'parameters' => (object) $summary->parameters,
                ],
                $this->summaries,
            ),
        ];
    }
}
