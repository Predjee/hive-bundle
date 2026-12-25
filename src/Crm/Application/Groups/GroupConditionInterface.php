<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Groups;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsSectionBuilder;

/**
 * One thing a group of contacts can ask, as a section of its form. Autoconfigured services are tagged automatically. Replace or remove
 * a bundle condition by decorating its service.
 *
 * @api
 */
#[AutoconfigureTag(self::TAG)]
interface GroupConditionInterface
{
    public const string TAG = 'yiggle_hive.crm.group_condition';

    /**
     * Prefixed by its owner, such as `app.region`.
     */
    public static function key(): string;

    /**
     * The fields it stores. No two conditions may claim the same key.
     *
     * @return list<string>
     */
    public static function payloadKeys(): array;

    /**
     * In steps of 100, so others can slot in between.
     */
    public function position(): int;

    /**
     * Depends on installation and configuration only, never on the current user: Sulu caches form metadata.
     */
    public function isAvailable(): bool;

    public function build(SettingsSectionBuilder $section): void;

    /**
     * Who meets it now. Null when the editor asked nothing, so everybody does.
     *
     * @param array<string, mixed> $values its own fields, as the form sent them; a field that is not there was never filled in
     * @param list<string>|null $among only these matter, such as for one visitor; answering more than these is no mistake
     *
     * @return list<string>|null ids of contacts
     */
    public function contactsThatMeet(array $values, ?array $among): ?array;
}
