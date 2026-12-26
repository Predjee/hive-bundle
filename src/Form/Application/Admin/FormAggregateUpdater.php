<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin;

use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSections;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * The caller only saves the form.
 *
 * @internal
 */
final readonly class FormAggregateUpdater
{
    public function __construct(
        private FormStructureSynchronizer $structure,
        private FormSettingsSections $sections,
    ) {
    }

    /**
     * @param array<string, mixed> $payload  the raw request, for the settings sections
     * @param bool                 $goesLive whether visitors get changes that waited
     */
    public function apply(FormInterface $form, FormAggregateInput $input, array $payload = [], bool $goesLive = false): void
    {
        $form->rename($input->title);

        if ($input->steps !== null) {
            $this->structure->sync($form, array_values($input->steps));
        }

        $this->sections->write($form, $payload, $goesLive);
    }
}
