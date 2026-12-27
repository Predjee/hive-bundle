<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Infrastructure\Mail\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Processing\Application\Admin\ProcessingAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\EmptyListState;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * The tab of *Settings > Processing* with the submissions whose confirmation is missing.
 *
 * @internal
 */
#[AutoconfigureTag('sulu.admin')]
final class UnconfirmedAdmin extends Admin
{
    public const string RESOURCE_KEY = 'hive_unconfirmed_submissions';

    public const string LIST_KEY = 'hive_unconfirmed_submissions_list';

    public const string VIEW = ProcessingAdminKeys::VIEW . '.unconfirmed';

    public function __construct(
        private readonly ViewBuilderFactoryInterface $viewBuilderFactory,
        private readonly SecurityCheckerInterface $securityChecker,
    ) {
    }

    // After the admin of the screen it adds to.
    #[\Override]
    public static function getPriority(): int
    {
        return 4;
    }

    #[\Override]
    public function configureViews(ViewCollection $viewCollection): void
    {
        if (! $this->securityChecker->hasPermission(ProcessingAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)) {
            return;
        }
        $viewCollection->add($this->viewBuilderFactory
            ->createListViewBuilder(self::VIEW, '/unconfirmed')
            ->setResourceKey(self::RESOURCE_KEY)
            ->setListKey(self::LIST_KEY)
            ->setTabTitle('yiggle_hive.processing.tabs.unconfirmed')
            ->addListAdapters([EmptyListState::ADAPTER])
            ->addAdapterOptions(EmptyListState::allClear('yiggle_hive.processing.unconfirmed_empty', 'yiggle_hive.processing.unconfirmed_empty_next')->adapterOptions())
            ->addToolbarActions($this->securityChecker->hasPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT) ? [new ToolbarAction('yiggle_hive.resend_confirmation')] : [])
            ->disableSearching()
            ->disablePagination()
            ->disableColumnOptions()
            ->setParent(ProcessingAdminKeys::VIEW));
    }
}
