<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin\Overview;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSections;
use Yiggle\Hive\Form\Application\Admin\Settings\SettingsSummary;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * Limited to what the current user may see.
 *
 * @internal
 */
final readonly class FormOverview
{
    /**
     * @param iterable<FormOverviewBlockInterface> $blocks
     * @param iterable<FormOverviewWarningsInterface> $warnings
     */
    public function __construct(
        private FormSettingsSections $sections,
        #[AutowireIterator(FormOverviewBlockInterface::class)]
        private iterable $blocks = [],
        #[AutowireIterator(FormOverviewWarningsInterface::class)]
        private iterable $warnings = [],
    ) {
    }

    /**
     * @return array{status: string, openFrom: string|null, openUntil: string|null, hasSteps: bool, blocks: object, warnings: list<array<string, mixed>>, summaries: object}
     */
    public function of(FormInterface $form): array
    {
        $summaries = $this->sections->summaries($form);

        return [
            'status' => $form->isPublished() ? 'online' : 'draft',
            'openFrom' => $form->getAvailabilitySettings()->getOpenFrom()?->format(\DATE_ATOM),
            'openUntil' => $form->getAvailabilitySettings()->getOpenUntil()?->format(\DATE_ATOM),
            'hasSteps' => $form->formSteps()->ordered() !== [],
            'blocks' => (object) $this->blocks($form),
            'warnings' => $this->warnings($form, $summaries),
            'summaries' => (object) $this->summariesByTab($summaries),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function blocks(FormInterface $form): array
    {
        $blocks = [];
        foreach ($this->blocks as $block) {
            $data = $block->read($form);
            if ($data !== null) {
                $blocks[$block::key()] = $data;
            }
        }

        return $blocks;
    }

    /**
     * Those of other contexts first, then the settings sections that need attention.
     *
     * @param array<string, SettingsSummary> $summaries
     * @return list<array<string, mixed>>
     */
    private function warnings(FormInterface $form, array $summaries): array
    {
        $warnings = [];
        foreach ($this->warnings as $contributor) {
            foreach ($contributor->warnings($form) as $warning) {
                $warnings[] = $warning->toArray();
            }
        }
        foreach ($summaries as $sectionKey => $summary) {
            if ($summary->attention !== null) {
                $warnings[] = new OverviewWarning($summary->attention, $this->sections->tabOf($sectionKey), $sectionKey, $summary->parameters)->toArray();
            }
        }

        return $warnings;
    }

    /**
     * @param array<string, SettingsSummary> $summaries
     * @return array<string, array<string, array{key: string, parameters: object}>>
     */
    private function summariesByTab(array $summaries): array
    {
        $byTab = [];
        foreach ($summaries as $sectionKey => $summary) {
            $byTab[$this->sections->tabOf($sectionKey)][$sectionKey] = self::summary($summary);
        }

        return $byTab;
    }

    /**
     * @return array{key: string, parameters: object}
     */
    private static function summary(SettingsSummary $summary): array
    {
        return [
            'key' => $summary->key,
            'parameters' => (object) $summary->parameters,
        ];
    }
}
