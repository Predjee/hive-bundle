<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Infrastructure\Sulu\Admin\View;

use Sulu\Bundle\ActivityBundle\Infrastructure\Sulu\Admin\View\ActivityViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Bundle\ReferenceBundle\Infrastructure\Sulu\Admin\View\ReferenceViewBuilderFactoryInterface;
use Yiggle\Hive\Form\Application\Admin\FormAdminKeys;

/**
 * Changed by and which pages embed it (references). The last tab, after the tabs other contexts add; hidden without
 * either bundle permission.
 *
 * @internal
 */
final readonly class FormInsightsViews implements FormViewConfiguratorInterface
{
    public const string VIEW = FormAdminKeys::EDIT_VIEW . '.insights';

    public function __construct(
        private ViewBuilderFactoryInterface $viewBuilderFactory,
        private ?ActivityViewBuilderFactoryInterface $activityViewBuilderFactory = null,
        private ?ReferenceViewBuilderFactoryInterface $referenceViewBuilderFactory = null,
    ) {
    }

    #[\Override]
    public function configure(ViewCollection $views): void
    {
        $activity = $this->activityViewBuilderFactory?->hasActivityListPermission() === true ? $this->activityViewBuilderFactory : null;
        $references = $this->referenceViewBuilderFactory?->hasReferenceListPermission() === true ? $this->referenceViewBuilderFactory : null;
        if ($activity === null && $references === null) {
            return;
        }

        $views->add(
            $this->viewBuilderFactory
                ->createResourceTabViewBuilder(self::VIEW, '/insights')
                ->setResourceKey(FormAdminKeys::RESOURCE_KEY)
                ->setTabOrder(FormAdminKeys::TAB_INSIGHTS)
                ->setTabTitle('sulu_admin.insights')
                ->setTitleProperty('')
                ->setParent(FormAdminKeys::EDIT_VIEW)
        );
        $this->addLists($views, $activity, $references);
    }

    private function addLists(ViewCollection $views, ?ActivityViewBuilderFactoryInterface $activity, ?ReferenceViewBuilderFactoryInterface $references): void
    {
        if ($activity !== null) {
            $views->add($activity->createActivityListViewBuilder(self::VIEW . '.activity', '/activities', FormAdminKeys::RESOURCE_KEY)->setParent(self::VIEW));
        }
        if ($references !== null) {
            $views->add($references->createReferenceListViewBuilder(self::VIEW . '.reference', '/references', FormAdminKeys::RESOURCE_KEY)->setParent(self::VIEW));
        }
    }
}
