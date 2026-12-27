<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin\Overview;

/**
 * An `admin` translation key and parameters, plus the tab (and settings section) where it is fixed.
 *
 * @api
 */
final readonly class OverviewWarning
{
    /**
     * *Steps & fields*.
     */
    public const string STEPS_TAB = 'steps';

    /**
     * *Emails*.
     */
    public const string EMAILS_TAB = 'emails';

    /**
     * @param array<string, string|int> $parameters
     * @param string|null               $view       the admin view where it is fixed, for one outside the form
     * @param array<string, string>     $attributes of the route of that view
     */
    public function __construct(
        public string $key,
        public string $tab,
        public ?string $section = null,
        public array $parameters = [],
        public ?string $view = null,
        public array $attributes = [],
    ) {
    }

    /**
     * @internal
     *
     * @return array{key: string, tab: string, section: string|null, parameters: object, view: string|null, attributes: object}
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'tab' => $this->tab,
            'section' => $this->section,
            'parameters' => (object) $this->parameters,
            'view' => $this->view,
            'attributes' => (object) $this->attributes,
        ];
    }
}
