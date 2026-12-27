<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Infrastructure\Sulu\Admin\View;

use Sulu\Bundle\AdminBundle\Admin\View\View;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderTrait;

/**
 * A tab with all it was built with, under another name and parent.
 *
 * @internal
 */
final class CopiedTab implements ViewBuilderInterface
{
    use ViewBuilderTrait;

    public function __construct(ViewBuilderInterface $tab, string $name, string $parent)
    {
        $original = $tab->getView();
        $this->view = new View($name, $original->getPath(), $original->getType())->mergeViewOptions($original)->setParent($parent);
    }

    #[\Override]
    public function getView(): View
    {
        return clone $this->view;
    }
}
