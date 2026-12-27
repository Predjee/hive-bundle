<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Template;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Form\Application\Kind\StarterField;

/**
 * Questions a new form can start with, for editors to choose when they add one. Everything it places can be changed or removed.
 * Autoconfigured services are tagged automatically.
 *
 * @api
 */
#[AutoconfigureTag]
interface FormTemplateInterface
{
    /**
     * Prefixed by its owner, such as `app.membership`.
     */
    public function key(): string;

    /**
     * In steps of 100, so others can slot in between.
     */
    public function position(): int;

    /**
     * Translation key (domain `admin`).
     */
    public function label(): string;

    /**
     * What it is for in one sentence: a translation key (domain `admin`).
     */
    public function description(): string;

    /**
     * A name of the admin icon set, or null for none.
     */
    public function icon(): ?string;

    /**
     * @return array<string, string> title of every step by the key its fields name; text or a translation key (domain `yiggle_hive`)
     */
    public function steps(): array;

    /**
     * The first email field among them gets the confirmation mail.
     *
     * @return list<StarterField> in order
     */
    public function fields(): array;
}
