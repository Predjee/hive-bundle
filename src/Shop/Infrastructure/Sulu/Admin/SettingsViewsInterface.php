<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * The screens of one part of the shop that its settings permission opens.
 *
 * @internal
 */
#[AutoconfigureTag]
interface SettingsViewsInterface
{
    public function add(ViewCollection $views, bool $canEdit): void;
}
