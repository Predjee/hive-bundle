<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Infrastructure\Sulu\Admin\View;

use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;

/**
 * Adds one group of the form's admin views. `FormAdmin` calls them in order, after checking the user may see forms.
 *
 * @internal
 */
interface FormViewConfiguratorInterface
{
    public function configure(ViewCollection $views): void;
}
