<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Layout;

use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Contracts\Service\ServiceProviderInterface;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceBlockCatalogInterface;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceBlockRule;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceBlockSetting;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsField;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsFieldOption;

/**
 * @internal
 */
final readonly class InvoiceBlockRegistry implements InvoiceBlockCatalogInterface
{
    public const string CHOICES = 'values';

    /**
     * @param ServiceProviderInterface<InvoiceBlockInterface> $blocks
     */
    public function __construct(
        #[AutowireLocator(AsInvoiceBlock::TAG, indexAttribute: 'key')]
        private ServiceProviderInterface $blocks,
    ) {
    }

    public function get(string $key): ?InvoiceBlockInterface
    {
        return $this->blocks->has($key) ? $this->blocks->get($key) : null;
    }

    /**
     * @return array<string, InvoiceBlockInterface>
     */
    public function all(): array
    {
        $blocks = [];
        foreach (array_keys($this->blocks->getProvidedServices()) as $key) {
            $blocks[$key] = $this->blocks->get($key);
        }

        return $blocks;
    }

    #[\Override]
    public function rule(string $block): ?InvoiceBlockRule
    {
        $registered = $this->get($block);

        return $registered instanceof InvoiceBlockInterface ? self::ruleOf($block, $registered) : null;
    }

    #[\Override]
    public function required(): array
    {
        $rules = [];
        foreach ($this->all() as $key => $block) {
            if ($block->isRequired()) {
                $rules[] = self::ruleOf($key, $block);
            }
        }

        return $rules;
    }

    private static function ruleOf(string $key, InvoiceBlockInterface $block): InvoiceBlockRule
    {
        return new InvoiceBlockRule(
            $key,
            $block->allowedZones(),
            $block->isRequired(),
            array_map(
                static fn (SettingsField $field): InvoiceBlockSetting => self::settingOf($key, $field),
                $block->settings()->fields(),
            ),
        );
    }

    private static function settingOf(string $key, SettingsField $field): InvoiceBlockSetting
    {
        return match ($field->type()) {
            'single_select' => InvoiceBlockSetting::choice($field->name(), self::choicesOf($field)),
            'checkbox' => InvoiceBlockSetting::switch($field->name()),
            'text_line', 'text_area' => InvoiceBlockSetting::text($field->name()),
            default => throw new \LogicException(\sprintf(
                'The invoice block "%s" has a setting "%s" of type "%s"; invoice blocks take text, a switch or a single choice.',
                $key,
                $field->name(),
                $field->type(),
            )),
        };
    }

    /**
     * @return list<string|int>
     */
    private static function choicesOf(SettingsField $field): array
    {
        foreach ($field->options() as $option) {
            if ($option->name === self::CHOICES && $option->type === SettingsFieldOption::COLLECTION) {
                return array_column($option->entries, 'name');
            }
        }

        return [];
    }
}
